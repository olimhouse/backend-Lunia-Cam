<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful registration.
     */
    public function test_user_can_register_and_receives_token_pair(): void
    {
        $payload = [
            'name' => 'Sayyid Muhammad',
            'username' => 'sayyid_cam',
            'email' => 'sayyid@luniacam.com',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ];

        $response = $this->postJson('/api/v1/auth/register', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Registrasi berhasil. Selamat datang di Lunia Cam!',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'name',
                        'username',
                        'email',
                        'avatar_url',
                        'quota_used',
                        'max_quota',
                        'created_at',
                    ],
                    'tokens' => [
                        'access_token',
                        'refresh_token',
                        'token_type',
                        'access_expires_in',
                        'refresh_expires_in',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'sayyid@luniacam.com',
            'username' => 'sayyid_cam',
            'max_quota' => 50,
        ]);
    }

    /**
     * Test successful login.
     */
    public function test_user_can_login_with_valid_credentials(): void
    {
        User::create([
            'name' => 'Sayyid Muhammad',
            'username' => 'sayyid_cam',
            'email' => 'sayyid@luniacam.com',
            'password' => 'SecurePass123',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'sayyid@luniacam.com',
            'password' => 'SecurePass123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Login berhasil.',
            ])
            ->assertJsonStructure([
                'data' => [
                    'user',
                    'tokens' => [
                        'access_token',
                        'refresh_token',
                        'token_type',
                    ],
                ],
            ]);
    }

    /**
     * Test login failure with wrong credentials returns 401 INVALID_CREDENTIALS.
     */
    public function test_login_fails_with_invalid_credentials(): void
    {
        User::create([
            'name' => 'Sayyid Muhammad',
            'username' => 'sayyid_cam',
            'email' => 'sayyid@luniacam.com',
            'password' => 'SecurePass123',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'sayyid@luniacam.com',
            'password' => 'WrongPassword999',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'error_code' => 'INVALID_CREDENTIALS',
                'message' => 'Email atau password salah.',
            ]);
    }

    /**
     * Test authenticated profile (me) endpoint.
     */
    public function test_authenticated_user_can_access_me_profile(): void
    {
        $user = User::create([
            'name' => 'Sayyid Muhammad',
            'username' => 'sayyid_cam',
            'email' => 'sayyid@luniacam.com',
            'password' => 'SecurePass123',
        ]);

        $token = $user->createToken('access_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'email' => 'sayyid@luniacam.com',
                        'max_quota' => 50,
                    ],
                ],
            ]);
    }

    /**
     * Test token refresh flow and rotation.
     */
    public function test_user_can_refresh_token_and_old_token_is_revoked(): void
    {
        $user = User::create([
            'name' => 'Sayyid Muhammad',
            'username' => 'sayyid_cam',
            'email' => 'sayyid@luniacam.com',
            'password' => 'SecurePass123',
        ]);

        $refreshToken = $user->createToken('refresh_token', ['issue-access-token'], now()->addDays(14))->plainTextToken;

        $response = $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $refreshToken,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Token berhasil diperbarui.',
            ])
            ->assertJsonStructure([
                'data' => [
                    'tokens' => [
                        'access_token',
                        'refresh_token',
                    ],
                ],
            ]);

        // Attempting to reuse the old refresh token should fail with 401
        $reuseResponse = $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $refreshToken,
        ]);

        $reuseResponse->assertStatus(401)
            ->assertJson([
                'success' => false,
                'error_code' => 'INVALID_REFRESH_TOKEN',
            ]);
    }

    /**
     * Test logout revokes token.
     */
    public function test_user_can_logout_and_revoke_current_token(): void
    {
        $user = User::create([
            'name' => 'Sayyid Muhammad',
            'username' => 'sayyid_cam',
            'email' => 'sayyid@luniacam.com',
            'password' => 'SecurePass123',
        ]);

        $token = $user->createToken('access_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Logout berhasil. Token telah dicabut.',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        // Accessing protected me endpoint should now fail with 401
        $afterLogoutResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/me');

        $afterLogoutResponse->assertStatus(401)
            ->assertJson([
                'success' => false,
                'error_code' => 'UNAUTHENTICATED',
            ]);
    }
}
