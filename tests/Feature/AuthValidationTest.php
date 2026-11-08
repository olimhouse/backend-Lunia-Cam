<?php

namespace Tests\Feature;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RefreshTokenRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::post('/api/v1/test-auth/register', function (RegisterRequest $request) {
            return response()->json([
                'success' => true,
                'data' => $request->validated(),
            ]);
        });

        Route::post('/api/v1/test-auth/login', function (LoginRequest $request) {
            return response()->json([
                'success' => true,
                'data' => $request->validated(),
            ]);
        });

        Route::post('/api/v1/test-auth/refresh', function (RefreshTokenRequest $request) {
            return response()->json([
                'success' => true,
                'data' => $request->validated(),
            ]);
        });
    }

    /**
     * Test register validation fails on empty input.
     */
    public function test_register_validation_fails_on_empty_payload(): void
    {
        $response = $this->postJson('/api/v1/test-auth/register', []);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'VALIDATION_ERROR',
            ])
            ->assertJsonStructure([
                'errors' => [
                    '*' => ['field', 'code', 'message'],
                ],
            ]);
    }

    /**
     * Test register validation fails on weak password (less than 8 chars or no numbers).
     */
    public function test_register_validation_fails_on_weak_password(): void
    {
        $response = $this->postJson('/api/v1/test-auth/register', [
            'name' => 'Valid Name',
            'username' => 'valid_user',
            'email' => 'valid@test.com',
            'password' => 'onlyletters',
            'password_confirmation' => 'onlyletters',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'VALIDATION_ERROR',
            ]);
    }

    /**
     * Test register validation fails on password confirmation mismatch.
     */
    public function test_register_validation_fails_on_password_mismatch(): void
    {
        $response = $this->postJson('/api/v1/test-auth/register', [
            'name' => 'Valid Name',
            'username' => 'valid_user',
            'email' => 'valid@test.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Different123',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'VALIDATION_ERROR',
            ]);
    }

    /**
     * Test register validation fails on duplicate email or username.
     */
    public function test_register_validation_fails_on_duplicate_email_or_username(): void
    {
        User::create([
            'name' => 'Existing User',
            'username' => 'existing_user',
            'email' => 'existing@test.com',
            'password' => 'Secret123',
        ]);

        $response = $this->postJson('/api/v1/test-auth/register', [
            'name' => 'New User',
            'username' => 'existing_user',
            'email' => 'existing@test.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'VALIDATION_ERROR',
            ]);
    }

    /**
     * Test register validation succeeds with valid input.
     */
    public function test_register_validation_succeeds_with_valid_input(): void
    {
        $response = $this->postJson('/api/v1/test-auth/register', [
            'name' => '  Sayyid Muhammad  ',
            'username' => 'Sayyid_Cam',
            'email' => '  Sayyid@LuniaCam.com  ',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Sayyid Muhammad',
                    'username' => 'sayyid_cam',
                    'email' => 'sayyid@luniacam.com',
                ],
            ]);
    }

    /**
     * Test login validation fails on invalid email or empty password.
     */
    public function test_login_validation_fails_on_invalid_data(): void
    {
        $response = $this->postJson('/api/v1/test-auth/login', [
            'email' => 'not-an-email',
            'password' => '',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'VALIDATION_ERROR',
            ]);
    }

    /**
     * Test refresh token validation fails when token is omitted.
     */
    public function test_refresh_token_validation_fails_on_missing_token(): void
    {
        $response = $this->postJson('/api/v1/test-auth/refresh', []);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'VALIDATION_ERROR',
            ]);
    }
}

