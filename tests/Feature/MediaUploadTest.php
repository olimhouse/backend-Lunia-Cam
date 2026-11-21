<?php

namespace Tests\Feature;

use App\Models\Photo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MediaUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local_photos');
    }

    /**
     * Helper to create a valid JPEG binary content with real magic bytes.
     */
    protected function createValidJpegContent(int $width = 400, int $height = 300): string
    {
        $im = imagecreatetruecolor($width, $height);
        $bgColor = imagecolorallocate($im, 70, 130, 180);
        imagefill($im, 0, 0, $bgColor);

        ob_start();
        imagejpeg($im, null, 85);
        $content = ob_get_clean();
        imagedestroy($im);

        return $content;
    }

    /**
     * Test unauthenticated access is rejected.
     */
    public function test_unauthenticated_user_cannot_request_upload_intent(): void
    {
        $response = $this->postJson('/api/v1/media/upload-intent', [
            'raw_filename' => 'photo.jpg',
            'raw_mime_type' => 'image/jpeg',
            'raw_size' => 1024000,
            'final_filename' => 'photo.webp',
            'final_mime_type' => 'image/webp',
            'final_size' => 512000,
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'error_code' => 'UNAUTHENTICATED',
            ]);
    }

    /**
     * Test authenticated user can successfully request upload intent.
     */
    public function test_authenticated_user_can_request_upload_intent(): void
    {
        $user = User::factory()->create(['quota_used' => 0, 'max_quota' => 50]);
        Sanctum::actingAs($user);

        $payload = [
            'raw_filename' => 'camera_raw.jpg',
            'raw_mime_type' => 'image/jpeg',
            'raw_size' => 2048000,
            'final_filename' => 'camera_filtered.webp',
            'final_mime_type' => 'image/webp',
            'final_size' => 1024000,
        ];

        $response = $this->postJson('/api/v1/media/upload-intent', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Upload URL berhasil diterbitkan. URL berlaku selama 15 menit.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'photo_id',
                    'raw_upload' => ['url', 'method', 'headers', 'expires_at'],
                    'final_upload' => ['url', 'method', 'headers', 'expires_at'],
                ],
            ]);

        $this->assertNotNull($response->json('data.photo_id'));
    }

    /**
     * Test user cannot request intent when gallery quota is exceeded.
     */
    public function test_upload_intent_fails_when_user_exceeds_quota(): void
    {
        $user = User::factory()->create(['quota_used' => 50, 'max_quota' => 50]);
        Sanctum::actingAs($user);

        $payload = [
            'raw_filename' => 'camera_raw.jpg',
            'raw_mime_type' => 'image/jpeg',
            'raw_size' => 2048000,
            'final_filename' => 'camera_filtered.webp',
            'final_mime_type' => 'image/webp',
            'final_size' => 1024000,
        ];

        $response = $this->postJson('/api/v1/media/upload-intent', $payload);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error_code' => 'QUOTA_EXCEEDED',
            ]);
    }

    /**
     * Test validation rules on upload intent payload.
     */
    public function test_upload_intent_validates_mime_types_and_size_limits(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Disallowed MIME type (image/gif)
        $response = $this->postJson('/api/v1/media/upload-intent', [
            'raw_filename' => 'anim.gif',
            'raw_mime_type' => 'image/gif',
            'raw_size' => 1024,
            'final_filename' => 'anim.gif',
            'final_mime_type' => 'image/gif',
            'final_size' => 1024,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'VALIDATION_ERROR',
            ]);

        // File size exceeds 10MB limit (10,485,761 bytes)
        $responseTooLarge = $this->postJson('/api/v1/media/upload-intent', [
            'raw_filename' => 'huge.jpg',
            'raw_mime_type' => 'image/jpeg',
            'raw_size' => 10485761,
            'final_filename' => 'huge.webp',
            'final_mime_type' => 'image/webp',
            'final_size' => 1024,
        ]);

        $responseTooLarge->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'VALIDATION_ERROR',
            ]);
    }

    /**
     * Test confirm fails if photo_id was never registered.
     */
    public function test_confirm_upload_fails_if_photo_not_found(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/media/confirm', [
            'photo_id' => '00000000-0000-0000-0000-000000000000',
        ]);

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'error_code' => 'PHOTO_NOT_FOUND',
            ]);
    }

    /**
     * Test confirm fails if file was not uploaded to storage.
     */
    public function test_confirm_upload_fails_if_file_not_yet_in_storage(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $intentRes = $this->postJson('/api/v1/media/upload-intent', [
            'raw_filename' => 'img.jpg',
            'raw_mime_type' => 'image/jpeg',
            'raw_size' => 1024000,
            'final_filename' => 'img.jpg',
            'final_mime_type' => 'image/jpeg',
            'final_size' => 1024000,
        ]);

        $photoId = $intentRes->json('data.photo_id');

        $confirmRes = $this->postJson('/api/v1/media/confirm', [
            'photo_id' => $photoId,
        ]);

        $confirmRes->assertStatus(400)
            ->assertJson([
                'success' => false,
                'error_code' => 'FILE_NOT_UPLOADED',
            ]);
    }

    /**
     * Test confirm fails if file in storage is corrupt or does not match claimed magic bytes.
     */
    public function test_confirm_upload_fails_if_magic_bytes_inspection_fails(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $intentRes = $this->postJson('/api/v1/media/upload-intent', [
            'raw_filename' => 'img.jpg',
            'raw_mime_type' => 'image/jpeg',
            'raw_size' => 1024,
            'final_filename' => 'img.jpg',
            'final_mime_type' => 'image/jpeg',
            'final_size' => 1024,
        ]);

        $photoId = $intentRes->json('data.photo_id');

        // Store a fake text file instead of JPEG binary
        Storage::disk('local_photos')->put("photos/{$user->id}/final/{$photoId}.jpg", 'MALICIOUS_PHP_SCRIPT_CONTENT');

        $confirmRes = $this->postJson('/api/v1/media/confirm', [
            'photo_id' => $photoId,
        ]);

        $confirmRes->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'FILE_INTEGRITY_FAILED',
            ]);
    }

    /**
     * Test successful confirm workflow generates thumbnail, saves to DB, and increments user quota.
     */
    public function test_confirm_upload_success_generates_thumbnail_and_increments_quota(): void
    {
        $user = User::factory()->create(['quota_used' => 2, 'max_quota' => 50]);
        Sanctum::actingAs($user);

        $intentRes = $this->postJson('/api/v1/media/upload-intent', [
            'raw_filename' => 'raw_camera.jpg',
            'raw_mime_type' => 'image/jpeg',
            'raw_size' => 2000000,
            'final_filename' => 'final_camera.jpg',
            'final_mime_type' => 'image/jpeg',
            'final_size' => 1500000,
        ]);

        $photoId = $intentRes->json('data.photo_id');

        // Put valid JPEG binary into storage
        $validJpeg = $this->createValidJpegContent(400, 300);
        Storage::disk('local_photos')->put("photos/{$user->id}/final/{$photoId}.jpg", $validJpeg);

        $confirmRes = $this->postJson('/api/v1/media/confirm', [
            'photo_id' => $photoId,
            'caption' => 'Pantai sore hari 🌅',
            'aspect_ratio' => '4:3',
        ]);

        $confirmRes->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Foto berhasil disimpan ke gallery.',
                'data' => [
                    'id' => $photoId,
                    'caption' => 'Pantai sore hari 🌅',
                    'aspect_ratio' => '4:3',
                ],
            ]);

        // Thumbnail file must be generated in storage
        $expectedThumbPath = "photos/{$user->id}/thumbnails/{$photoId}_thumb.webp";
        Storage::disk('local_photos')->assertExists($expectedThumbPath);

        // Photo record must exist in database
        $this->assertDatabaseHas('photos', [
            'id' => $photoId,
            'user_id' => $user->id,
            'width' => 400,
            'height' => 300,
        ]);

        // User quota must be incremented from 2 to 3
        $this->assertEquals(3, $user->fresh()->quota_used);
    }

    /**
     * Test re-confirming an already confirmed photo returns 409 conflict.
     */
    public function test_reconfirming_photo_returns_409_conflict(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $photo = Photo::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->postJson('/api/v1/media/confirm', [
            'photo_id' => $photo->id,
        ]);

        $response->assertStatus(409)
            ->assertJson([
                'success' => false,
                'error_code' => 'ALREADY_CONFIRMED',
            ]);
    }

    /**
     * Test another user cannot confirm someone else's upload intent.
     */
    public function test_another_user_cannot_confirm_upload_intent(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Sanctum::actingAs($userA);

        $intentRes = $this->postJson('/api/v1/media/upload-intent', [
            'raw_filename' => 'user_a.jpg',
            'raw_mime_type' => 'image/jpeg',
            'raw_size' => 1000,
            'final_filename' => 'user_a.jpg',
            'final_mime_type' => 'image/jpeg',
            'final_size' => 1000,
        ]);

        $photoId = $intentRes->json('data.photo_id');

        // Now switch acting user to User B
        Sanctum::actingAs($userB);

        $confirmRes = $this->postJson('/api/v1/media/confirm', [
            'photo_id' => $photoId,
        ]);

        $confirmRes->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error_code' => 'FORBIDDEN',
            ]);
    }
}
