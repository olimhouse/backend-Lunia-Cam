<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test requesting password reset token successfully.
     */
    public function test_user_can_request_forgot_password_token(): void
    {
        $user = User::factory()->create([
            'email' => 'user@luniacam.com',
        ]);

        $response = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'user@luniacam.com',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'email' => 'user@luniacam.com',
                    'expires_in' => 900,
                ],
            ]);

        $this->assertNotNull($response->json('data.reset_token'));
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'user@luniacam.com',
        ]);
    }

    /**
     * Test forgot password returns 404 when email not registered.
     */
    public function test_forgot_password_returns_404_for_unregistered_email(): void
    {
        $response = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'nonexistent@luniacam.com',
        ]);

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'error_code' => 'USER_NOT_FOUND',
            ]);
    }

    /**
     * Test forgot password validation error on invalid input.
     */
    public function test_forgot_password_validates_email_format(): void
    {
        $response = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'not-an-email',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'VALIDATION_ERROR',
            ]);
    }

    /**
     * Test user can successfully reset password with valid token.
     */
    public function test_user_can_reset_password_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'user@luniacam.com',
            'password' => 'OldPassword123',
        ]);

        $forgotResponse = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'user@luniacam.com',
        ]);

        $token = $forgotResponse->json('data.reset_token');

        $resetResponse = $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'user@luniacam.com',
            'token' => $token,
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ]);

        $resetResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        // Token should be removed after use
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'user@luniacam.com',
        ]);

        // User should now be able to login with the new password
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'user@luniacam.com',
            'password' => 'NewPassword456',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    /**
     * Test reset password fails with incorrect token.
     */
    public function test_reset_password_fails_with_invalid_token(): void
    {
        User::factory()->create([
            'email' => 'user@luniacam.com',
        ]);

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'user@luniacam.com',
            'token' => 'invalid-token-123',
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'error_code' => 'INVALID_RESET_TOKEN',
            ]);
    }

    /**
     * Test reset password fails when token is older than 15 minutes.
     */
    public function test_reset_password_fails_when_token_is_expired(): void
    {
        $user = User::factory()->create([
            'email' => 'user@luniacam.com',
        ]);

        $rawToken = 'sample_expired_token_abc';
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => hash('sha256', $rawToken),
            'created_at' => Carbon::now()->subMinutes(16),
        ]);

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'user@luniacam.com',
            'token' => $rawToken,
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'error_code' => 'INVALID_RESET_TOKEN',
            ]);
    }

    /**
     * Test reset password revokes all active Sanctum tokens.
     */
    public function test_reset_password_revokes_all_active_tokens(): void
    {
        $user = User::factory()->create([
            'email' => 'user@luniacam.com',
        ]);

        // Issue tokens
        $user->createToken('access_token');
        $user->createToken('refresh_token');

        $this->assertCount(2, $user->tokens);

        $forgotResponse = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'user@luniacam.com',
        ]);

        $token = $forgotResponse->json('data.reset_token');

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'user@luniacam.com',
            'token' => $token,
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ]);

        $this->assertCount(0, $user->fresh()->tokens);
    }

    /**
     * Test validation rules for password confirmation and complexity.
     */
    public function test_reset_password_validation_rules(): void
    {
        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'user@luniacam.com',
            'token' => 'sample-token',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'VALIDATION_ERROR',
            ]);
    }
}
