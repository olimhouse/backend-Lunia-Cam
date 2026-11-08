<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with minimum dev/staging foundation data.
     */
    public function run(): void
    {
        // 1. Minimum Dev / Staging Test User
        $devUser = User::firstOrCreate(
            ['email' => 'dev@luniacam.com'],
            [
                'name' => 'Dev Tester',
                'username' => 'dev_tester',
                'password' => 'Password123',
                'quota_used' => 0,
                'max_quota' => 50,
                'email_verified_at' => now(),
            ]
        );

        // 2. Minimum Default System Frame (Asset)
        Asset::firstOrCreate(
            [
                'name' => 'Classic Polar Frame',
                'type' => 'frame',
            ],
            [
                'created_by' => $devUser->id,
                'preview_url' => 'https://assets.luniacam.com/frames/classic_polar_preview.webp',
                'asset_url' => 'https://assets.luniacam.com/frames/classic_polar.webp',
                'is_limited' => false,
                'is_active' => true,
            ]
        );

        // 3. Minimum Default System Effect (Asset)
        Asset::firstOrCreate(
            [
                'name' => 'Warm Sunset',
                'type' => 'effect',
            ],
            [
                'created_by' => $devUser->id,
                'preview_url' => 'https://assets.luniacam.com/effects/warm_sunset_preview.webp',
                'asset_url' => 'https://assets.luniacam.com/effects/warm_sunset.webp',
                'is_limited' => false,
                'is_active' => true,
            ]
        );
    }
}
