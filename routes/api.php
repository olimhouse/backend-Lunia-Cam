<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\MediaUploadController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Lunia Cam V1.1.1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    // Health Check Endpoint (Public, Rate Limited)
    Route::get('/health', function () {
        try {
            DB::connection()->getPdo();
            $dbStatus = 'connected';
        } catch (\Throwable $e) {
            $dbStatus = 'disconnected';
        }

        return response()->json([
            'success' => true,
            'data' => [
                'status' => 'healthy',
                'database' => $dbStatus,
                'environment' => config('app.env'),
                'timestamp' => now()->toIso8601String(),
            ],
        ]);
    })->middleware('throttle:public');

    // Authentication Foundation Routes
    Route::prefix('auth')->group(function () {
        // Public Auth Endpoints (Rate Limited 5 req/min)
        Route::middleware('throttle:auth')->group(function () {
            Route::post('/register', [AuthController::class, 'register']);
            Route::post('/login', [AuthController::class, 'login']);
            Route::post('/refresh', [AuthController::class, 'refresh']);
            Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
            Route::post('/reset-password', [AuthController::class, 'resetPassword']);
        });

        // Protected Auth Endpoints
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
        });
    });

    // Media Upload Pipeline (Two-Phase Presigned Upload)
    Route::prefix('media')->group(function () {
        // Mock upload endpoint for local testing / dev environment
        Route::put('/mock-upload/{path}', [MediaUploadController::class, 'mockUpload'])->where('path', '.*');

        // Protected Media Endpoints
        Route::middleware(['auth:sanctum', 'throttle:uploads'])->group(function () {
            Route::post('/upload-intent', [MediaUploadController::class, 'uploadIntent']);
            Route::post('/confirm', [MediaUploadController::class, 'confirm']);
        });
    });

    // Authenticated User Profile (Sanctum protected fallback)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', function (Request $request) {
            return response()->json([
                'success' => true,
                'data' => $request->user(),
            ]);
        });
    });
});
