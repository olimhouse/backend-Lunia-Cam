<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that DatabaseSeeder successfully creates minimum dev/staging foundation data.
     */
    public function test_database_seeder_creates_dev_user_and_default_assets(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Verify Dev User
        $this->assertDatabaseHas('users', [
            'email' => 'dev@luniacam.com',
            'username' => 'dev_tester',
            'max_quota' => 50,
            'quota_used' => 0,
        ]);

        $devUser = User::where('email', 'dev@luniacam.com')->first();
        $this->assertNotNull($devUser);
        $this->assertNotNull($devUser->email_verified_at);

        // Verify Dev User can log in with Password123
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'dev@luniacam.com',
            'password' => 'Password123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Login berhasil.',
            ]);

        // Verify Default Frame Asset
        $this->assertDatabaseHas('assets', [
            'type' => 'frame',
            'name' => 'Classic Polar Frame',
            'is_active' => true,
        ]);

        // Verify Default Effect Asset
        $this->assertDatabaseHas('assets', [
            'type' => 'effect',
            'name' => 'Warm Sunset',
            'is_active' => true,
        ]);
    }

    /**
     * Test that DatabaseSeeder is idempotent when run multiple times.
     */
    public function test_database_seeder_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertEquals(1, User::where('email', 'dev@luniacam.com')->count());
        $this->assertEquals(1, Asset::where('type', 'frame')->count());
        $this->assertEquals(1, Asset::where('type', 'effect')->count());
    }
}

