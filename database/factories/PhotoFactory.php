<?php

namespace Database\Factories;

use App\Models\Photo;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Photo>
 */
class PhotoFactory extends Factory
{
    protected $model = Photo::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $id = (string) Str::uuid();

        return [
            'id' => $id,
            'user_id' => User::factory(),
            'frame_id' => null,
            'effect_id' => null,
            'file_name' => 'photo_' . Str::random(8) . '.webp',
            'raw_path' => "photos/raw/{$id}.jpg",
            'final_path' => "photos/final/{$id}.webp",
            'thumbnail_path' => "photos/thumbnails/{$id}_thumb.webp",
            'file_size_bytes' => 1024000,
            'width' => 1200,
            'height' => 900,
            'mime_type' => 'image/webp',
            'is_pinned' => false,
            'expires_at' => now()->addDays(14),
        ];
    }
}
