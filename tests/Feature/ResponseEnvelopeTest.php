<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ResponseEnvelopeTest extends TestCase
{
    /**
     * Test 404 Not Found response envelope.
     */
    public function test_not_found_returns_standard_error_envelope(): void
    {
        $response = $this->getJson('/api/v1/non-existent-endpoint');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'error_code' => 'NOT_FOUND',
                'message' => 'Resource tidak ditemukan.',
            ]);
    }

    /**
     * Test 401 Unauthenticated response envelope.
     */
    public function test_unauthenticated_returns_standard_error_envelope(): void
    {
        $response = $this->getJson('/api/v1/user');

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'error_code' => 'UNAUTHENTICATED',
                'message' => 'Token tidak valid atau sudah expired. Silakan login kembali.',
            ]);
    }

    /**
     * Test 405 Method Not Allowed response envelope.
     */
    public function test_method_not_allowed_returns_standard_error_envelope(): void
    {
        $response = $this->postJson('/api/v1/health');

        $response->assertStatus(405)
            ->assertJson([
                'success' => false,
                'error_code' => 'METHOD_NOT_ALLOWED',
            ]);
    }

    /**
     * Test 422 Validation Error returns standard envelope with formatted errors list.
     */
    public function test_validation_error_returns_standard_error_envelope(): void
    {
        Route::post('/api/v1/test-validation', function () {
            request()->validate([
                'email' => 'required|email',
                'password' => 'required|min:8',
            ]);

            return response()->json(['success' => true]);
        });

        $response = $this->postJson('/api/v1/test-validation', [
            'email' => 'not-an-email',
            'password' => 'short',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'error_code',
                'message',
                'errors' => [
                    '*' => ['field', 'code', 'message'],
                ],
            ])
            ->assertJson([
                'success' => false,
                'error_code' => 'VALIDATION_ERROR',
                'message' => 'Data yang dikirim tidak valid.',
            ]);
    }

    /**
     * Test 429 Rate Limit Exceeded returns standard error envelope.
     */
    public function test_rate_limiting_returns_standard_error_envelope(): void
    {
        Route::middleware('throttle:5,1')->get('/api/v1/test-throttle', function () {
            return response()->json(['success' => true]);
        });

        for ($i = 0; $i < 5; $i++) {
            $this->getJson('/api/v1/test-throttle');
        }

        $response = $this->getJson('/api/v1/test-throttle');

        $response->assertStatus(429)
            ->assertJson([
                'success' => false,
                'error_code' => 'RATE_LIMIT_EXCEEDED',
            ]);
    }
}

