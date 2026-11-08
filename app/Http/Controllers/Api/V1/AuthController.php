<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RefreshTokenRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Register a new user.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => $request->password,
        ]);

        $accessToken = $user->createToken('access_token', ['*'], now()->addMinutes(15));
        $refreshToken = $user->createToken('refresh_token', ['issue-access-token'], now()->addDays(14));

        return $this->successResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'avatar_url' => $user->avatar_url,
                'quota_used' => $user->quota_used,
                'max_quota' => $user->max_quota,
                'created_at' => $user->created_at->toIso8601String(),
            ],
            'tokens' => [
                'access_token' => $accessToken->plainTextToken,
                'refresh_token' => $refreshToken->plainTextToken,
                'token_type' => 'Bearer',
                'access_expires_in' => 900,
                'refresh_expires_in' => 1209600,
            ],
        ], 'Registrasi berhasil. Selamat datang di Lunia Cam!', 201);
    }

    /**
     * Authenticate an existing user.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $this->errorResponse('INVALID_CREDENTIALS', 'Email atau password salah.', 401);
        }

        $accessToken = $user->createToken('access_token', ['*'], now()->addMinutes(15));
        $refreshToken = $user->createToken('refresh_token', ['issue-access-token'], now()->addDays(14));

        return $this->successResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'avatar_url' => $user->avatar_url,
                'quota_used' => $user->quota_used,
                'max_quota' => $user->max_quota,
                'created_at' => $user->created_at->toIso8601String(),
            ],
            'tokens' => [
                'access_token' => $accessToken->plainTextToken,
                'refresh_token' => $refreshToken->plainTextToken,
                'token_type' => 'Bearer',
                'access_expires_in' => 900,
                'refresh_expires_in' => 1209600,
            ],
        ], 'Login berhasil.', 200);
    }

    /**
     * Refresh access and refresh tokens.
     */
    public function refresh(RefreshTokenRequest $request): JsonResponse
    {
        $tokenRecord = PersonalAccessToken::findToken($request->refresh_token);

        if (! $tokenRecord || ($tokenRecord->expires_at && $tokenRecord->expires_at->isPast())) {
            return $this->errorResponse(
                'INVALID_REFRESH_TOKEN',
                'Refresh token tidak valid atau sudah expired. Silakan login kembali.',
                401
            );
        }

        if ($tokenRecord->name !== 'refresh_token') {
            return $this->errorResponse(
                'INVALID_REFRESH_TOKEN',
                'Token yang diberikan bukan refresh token yang valid.',
                401
            );
        }

        /** @var User $user */
        $user = $tokenRecord->tokenable;

        // Revoke the old refresh token (token rotation)
        $tokenRecord->delete();

        // Issue new token pair
        $newAccessToken = $user->createToken('access_token', ['*'], now()->addMinutes(15));
        $newRefreshToken = $user->createToken('refresh_token', ['issue-access-token'], now()->addDays(14));

        return $this->successResponse([
            'tokens' => [
                'access_token' => $newAccessToken->plainTextToken,
                'refresh_token' => $newRefreshToken->plainTextToken,
                'token_type' => 'Bearer',
                'access_expires_in' => 900,
                'refresh_expires_in' => 1209600,
            ],
        ], 'Token berhasil diperbarui.', 200);
    }

    /**
     * Logout and revoke current access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(null, 'Logout berhasil. Token telah dicabut.', 200);
    }

    /**
     * Get authenticated user profile.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->successResponse([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'avatar_url' => $user->avatar_url,
                'quota_used' => $user->quota_used,
                'max_quota' => $user->max_quota,
                'quota_percentage' => $user->quota_percentage,
                'created_at' => $user->created_at->toIso8601String(),
            ],
        ], 'Data profil berhasil diambil.', 200);
    }
}

