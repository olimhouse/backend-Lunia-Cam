<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that auth rate limiter throttles requests after 5 attempts per minute.
     */
    public function test_auth_rate_limiter_throttles_after_five_requests(): void
    {
        $payload = [
            'email' => 'random@luniacam.com',
            'password' => 'WrongPass123',
        ];

        // Send 5 requests within the limit
        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/v1/auth/login', $payload);
            $this->assertContains($response->status(), [401, 422]);
        }

        // 6th request must be throttled
        $throttledResponse = $this->postJson('/api/v1/auth/login', $payload);

        $throttledResponse->assertStatus(429)
            ->assertJson([
                'success' => false,
                'error_code' => 'RATE_LIMIT_EXCEEDED',
            ])
            ->assertHeader('Retry-After');
    }

    /**
     * Test that expired access token is rejected by Sanctum with standard 401 error envelope.
     */
    public function test_expired_access_token_is_rejected(): void
    {
        $user = User::create([
            'name' => 'Security Tester',
            'username' => 'sec_tester',
            'email' => 'sec@luniacam.com',
            'password' => 'Password123',
        ]);

        // Issue token with past expiration
        $expiredToken = $user->createToken('access_token', ['*'], now()->subMinutes(5))->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$expiredToken}")
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'error_code' => 'UNAUTHENTICATED',
                'message' => 'Token tidak valid atau sudah expired. Silakan login kembali.',
            ]);
    }

    /**
     * Test that malformed or tampered token is rejected.
     */
    public function test_tampered_token_is_rejected(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer fake_invalid_token_99999')
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'error_code' => 'UNAUTHENTICATED',
            ]);
    }

    /**
     * Test that sensitive attributes (password hash, remember_token) are never leaked in JSON.
     */
    public function test_sensitive_attributes_are_never_leaked(): void
    {
        // 1. Register endpoint check
        $regResponse = $this->postJson('/api/v1/auth/register', [
            'name' => 'Leak Check',
            'username' => 'leak_check',
            'email' => 'leak@luniacam.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $regResponse->assertStatus(201);
        $regJson = json_encode($regResponse->json());
        $this->assertStringNotContainsString('password_hash', $regJson);
        $this->assertStringNotContainsString('remember_token', $regJson);

        // 2. Login endpoint check
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'leak@luniacam.com',
            'password' => 'Password123',
        ]);

        $loginResponse->assertStatus(200);
        $loginJson = json_encode($loginResponse->json());
        $this->assertStringNotContainsString('remember_token', $loginJson);

        // 3. Me endpoint check
        $token = $loginResponse->json('data.tokens.access_token');
        $meResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/me');

        $meResponse->assertStatus(200);
        $meJson = json_encode($meResponse->json());
        $this->assertStringNotContainsString('remember_token', $meJson);
    }
}

