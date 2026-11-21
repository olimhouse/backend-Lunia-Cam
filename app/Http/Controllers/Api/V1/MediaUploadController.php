<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Media\ConfirmUploadRequest;
use App\Http\Requests\Media\UploadIntentRequest;
use App\Models\Photo;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaUploadController extends Controller
{
    public function __construct(
        protected MediaStorageService $storageService
    ) {}

    /**
     * Request presigned upload URLs for raw and final images.
     */
    public function uploadIntent(UploadIntentRequest $request): JsonResponse
    {
        $user = $request->user();

        // Enforce quota limit (50 photos)
        if ($user->quota_used >= $user->max_quota) {
            return $this->errorResponse(
                'QUOTA_EXCEEDED',
                "Kuota gallery penuh. Anda sudah menyimpan {$user->quota_used} dari {$user->max_quota} foto. Hapus beberapa foto untuk melanjutkan.",
                403
            );
        }

        $photoId = (string) Str::uuid();
        $rawExt = pathinfo($request->raw_filename, PATHINFO_EXTENSION) ?: 'jpg';
        $finalExt = pathinfo($request->final_filename, PATHINFO_EXTENSION) ?: 'webp';

        $rawPath = "photos/{$user->id}/raw/{$photoId}.{$rawExt}";
        $finalPath = "photos/{$user->id}/final/{$photoId}.{$finalExt}";

        $rawUpload = $this->storageService->generateUploadUrl($rawPath, $request->raw_mime_type, $request->raw_size);
        $finalUpload = $this->storageService->generateUploadUrl($finalPath, $request->final_mime_type, $request->final_size);

        // Store intent in cache for 15 minutes TTL
        Cache::put("photo_intent:{$photoId}", [
            'photo_id' => $photoId,
            'user_id' => $user->id,
            'raw_path' => $rawPath,
            'final_path' => $finalPath,
            'raw_filename' => $request->raw_filename,
            'final_filename' => $request->final_filename,
            'raw_mime_type' => $request->raw_mime_type,
            'final_mime_type' => $request->final_mime_type,
            'raw_size' => $request->raw_size,
            'final_size' => $request->final_size,
            'created_at' => now(),
        ], now()->addMinutes(15));

        return $this->successResponse([
            'photo_id' => $photoId,
            'raw_upload' => $rawUpload,
            'final_upload' => $finalUpload,
        ], 'Upload URL berhasil diterbitkan. URL berlaku selama 15 menit.', 200);
    }

    /**
     * Confirm direct upload, inspect file, generate WebP thumbnail, and save photo.
     */
    public function confirm(ConfirmUploadRequest $request): JsonResponse
    {
        $user = $request->user();
        $photoId = $request->photo_id;

        $intent = Cache::get("photo_intent:{$photoId}");

        if (! $intent) {
            $existing = Photo::find($photoId);
            if ($existing) {
                return $this->errorResponse('ALREADY_CONFIRMED', 'Foto ini sudah pernah dikonfirmasi sebelumnya.', 409);
            }

            return $this->errorResponse('PHOTO_NOT_FOUND', 'Photo ID tidak ditemukan atau upload URL sudah expired.', 404);
        }

        if ($intent['user_id'] !== $user->id) {
            return $this->errorResponse('FORBIDDEN', 'Anda tidak memiliki akses ke resource ini.', 403);
        }

        $disk = $this->storageService->getPhotoDisk();

        // 1. Verify that file was uploaded to storage
        if (! Storage::disk($disk)->exists($intent['final_path'])) {
            return $this->errorResponse(
                'FILE_NOT_UPLOADED',
                'File belum terdeteksi di storage. Pastikan file sudah diupload ke URL yang diberikan sebelum mengonfirmasi.',
                400
            );
        }

        // 2. Validate magic bytes biner
        if (! $this->storageService->verifyMagicBytes($intent['final_path'], $intent['final_mime_type'])) {
            return $this->errorResponse(
                'FILE_INTEGRITY_FAILED',
                'File yang diupload tidak sesuai dengan MIME type yang diklaim. File mungkin corrupt atau bukan gambar yang valid.',
                422
            );
        }

        // 3. Generate thumbnail automatically (300px WebP)
        $thumbPath = "photos/{$user->id}/thumbnails/{$photoId}_thumb.webp";
        $thumbMeta = $this->storageService->generateThumbnail($intent['final_path'], $thumbPath, 300);

        // 4. Save photo record
        $photo = Photo::create([
            'id' => $photoId,
            'user_id' => $user->id,
            'frame_id' => $request->frame_id,
            'effect_id' => $request->effect_id ?? ($request->effect_ids[0] ?? null),
            'file_name' => $intent['final_filename'],
            'raw_path' => $intent['raw_path'],
            'final_path' => $intent['final_path'],
            'thumbnail_path' => $thumbPath,
            'file_size_bytes' => $intent['final_size'],
            'width' => $thumbMeta['width'],
            'height' => $thumbMeta['height'],
            'mime_type' => $intent['final_mime_type'],
            'is_pinned' => false,
            'expires_at' => now()->addDays(14),
        ]);

        // 5. Increment user quota usage
        $user->increment('quota_used');

        // 6. Forget cached intent
        Cache::forget("photo_intent:{$photoId}");

        return $this->successResponse([
            'id' => $photo->id,
            'raw_image_url' => $this->storageService->getUrl($photo->raw_path),
            'final_image_url' => $this->storageService->getUrl($photo->final_path),
            'thumbnail_url' => $this->storageService->getUrl($photo->thumbnail_path),
            'caption' => $request->caption,
            'aspect_ratio' => $request->aspect_ratio ?? '4:3',
            'is_pinned' => $photo->is_pinned,
            'file_info' => [
                'raw_size' => $intent['raw_size'],
                'raw_mime' => $intent['raw_mime_type'],
                'final_size' => $intent['final_size'],
                'final_mime' => $intent['final_mime_type'],
                'thumbnail_size' => $thumbMeta['thumbnail_size'],
                'thumbnail_mime' => 'image/webp',
            ],
            'ttl' => [
                'raw_expires_at' => now()->addDays(7)->toIso8601String(),
                'final_expires_at' => $photo->expires_at->toIso8601String(),
                'raw_remaining_seconds' => 604800,
                'final_remaining_seconds' => 1209600,
            ],
            'created_at' => $photo->created_at->toIso8601String(),
        ], 'Foto berhasil disimpan ke gallery.', 201);
    }

    /**
     * Local dev / test helper endpoint for simulated direct PUT upload.
     */
    public function mockUpload(Request $request, string $path): JsonResponse
    {
        $disk = $this->storageService->getPhotoDisk();
        $content = $request->getContent();
        Storage::disk($disk)->put($path, $content);

        return response()->json([
            'success' => true,
            'message' => 'File uploaded successfully.',
        ], 200);
    }
}
