<?php

namespace App\Services\Storage;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

class MediaStorageService
{
    /**
     * Get the configured storage disk for media.
     */
    public function getPhotoDisk(): string
    {
        return Config::get('filesystems.photo_disk', 'local_photos');
    }

    /**
     * Generate an upload URL (Presigned for S3/R2 or Local endpoint for dev).
     */
    public function generateUploadUrl(string $path, string $mimeType, int $size, int $ttlMinutes = 15): array
    {
        $disk = $this->getPhotoDisk();
        $diskConfig = Config::get("filesystems.disks.{$disk}", []);
        $driver = $diskConfig['driver'] ?? 'local';

        if ($driver === 's3' && ! empty($diskConfig['key']) && ! empty($diskConfig['secret'])) {
            /** @var \Illuminate\Filesystem\AwsS3V3Adapter $filesystemAdapter */
            $filesystemAdapter = Storage::disk($disk);
            $client = $filesystemAdapter->getClient();

            $command = $client->getCommand('PutObject', [
                'Bucket' => $diskConfig['bucket'] ?? 'lunia-cam-media',
                'Key' => $path,
                'ContentType' => $mimeType,
                'ContentLength' => $size,
            ]);

            $request = $client->createPresignedRequest($command, "+{$ttlMinutes} minutes");
            $url = (string) $request->getUri();
        } else {
            // Local dev / testing endpoint
            $url = url('/api/v1/media/mock-upload/' . ltrim($path, '/'));
        }

        return [
            'url' => $url,
            'method' => 'PUT',
            'headers' => [
                'Content-Type' => $mimeType,
                'Content-Length' => (string) $size,
            ],
            'expires_at' => now()->addMinutes($ttlMinutes)->toIso8601String(),
        ];
    }

    /**
     * Inspect file binary magic bytes to ensure MIME integrity.
     */
    public function verifyMagicBytes(string $path, string $expectedMimeType): bool
    {
        $disk = $this->getPhotoDisk();

        if (! Storage::disk($disk)->exists($path)) {
            return false;
        }

        $content = Storage::disk($disk)->get($path);
        if (empty($content) || strlen($content) < 12) {
            return false;
        }

        $header12 = substr($content, 0, 12);

        return match ($expectedMimeType) {
            'image/jpeg' => str_starts_with($header12, "\xFF\xD8\xFF"),
            'image/png' => str_starts_with($header12, "\x89PNG\r\n\x1a\n"),
            'image/webp' => str_starts_with($header12, 'RIFF') && substr($header12, 8, 4) === 'WEBP',
            default => false,
        };
    }

    /**
     * Generate an optimized WebP thumbnail (width 300px, aspect-ratio preserved).
     */
    public function generateThumbnail(string $sourcePath, string $targetPath, int $width = 300): array
    {
        $disk = $this->getPhotoDisk();
        $binary = Storage::disk($disk)->get($sourcePath);

        $manager = ImageManager::usingDriver(GdDriver::class);
        $image = $manager->decodeBinary($binary);

        $origWidth = $image->width();
        $origHeight = $image->height();

        // Scale proportionally to requested width
        $image->scale(width: $width);

        // Encode as WebP with 80% quality
        $encoded = $image->encodeUsingFormat(Format::WEBP, quality: 80);
        $thumbBinary = $encoded->toString();

        Storage::disk($disk)->put($targetPath, $thumbBinary, 'public');

        return [
            'width' => $origWidth,
            'height' => $origHeight,
            'thumbnail_path' => $targetPath,
            'thumbnail_size' => strlen($thumbBinary),
            'thumbnail_mime' => 'image/webp',
        ];
    }

    /**
     * Get the public access URL for a stored file.
     */
    public function getUrl(string $path): string
    {
        $disk = $this->getPhotoDisk();

        return Storage::disk($disk)->url($path);
    }
}
