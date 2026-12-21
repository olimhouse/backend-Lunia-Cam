<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = $_ENV['TRUSTED_PROXIES'] ?? $_SERVER['TRUSTED_PROXIES'] ?? getenv('TRUSTED_PROXIES');

        if (is_string($trustedProxies) && $trustedProxies !== '') {
            $middleware->trustProxies(
                at: $trustedProxies === '*' ? '*' : array_values(array_filter(array_map('trim', explode(',', $trustedProxies)))),
            );
        }

        $middleware->api(prepend: [
            \App\Http\Middleware\ForceJsonResponse::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // 1. Validation Exception (422)
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $formattedErrors = [];
                $failedRules = method_exists($e, 'validator') && $e->validator ? $e->validator->failed() : [];

                foreach ($e->errors() as $field => $messages) {
                    $fieldFailed = isset($failedRules[$field]) ? array_keys($failedRules[$field]) : [];
                    foreach ($messages as $idx => $msg) {
                        $rawRule = isset($fieldFailed[$idx]) ? strtoupper($fieldFailed[$idx]) : 'INVALID';
                        $code = match ($rawRule) {
                            'REQUIRED' => 'REQUIRED',
                            'EMAIL', 'REGEX', 'URL' => 'INVALID_FORMAT',
                            'MIN' => 'TOO_SHORT',
                            'MAX' => 'TOO_LONG',
                            'UNIQUE' => 'ALREADY_EXISTS',
                            'CONFIRMED' => 'MISMATCH',
                            'IN' => 'INVALID_VALUE',
                            'EXISTS' => 'INVALID_REFERENCE',
                            'MIMES', 'MIMETYPES' => 'INVALID_MIME',
                            default => $rawRule,
                        };

                        $formattedErrors[] = [
                            'field' => $field,
                            'code' => $code,
                            'message' => $msg,
                        ];
                    }
                }

                return response()->json([
                    'success' => false,
                    'error_code' => 'VALIDATION_ERROR',
                    'message' => 'Data yang dikirim tidak valid.',
                    'errors' => $formattedErrors,
                ], 422);
            }
        });

        // 2. Authentication Exception (401)
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'UNAUTHENTICATED',
                    'message' => 'Token tidak valid atau sudah expired. Silakan login kembali.',
                ], 401);
            }
        });

        // 3. Authorization / Access Denied (403)
        $exceptions->render(function (AccessDeniedHttpException|AuthorizationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'FORBIDDEN',
                    'message' => 'Anda tidak memiliki akses ke resource ini.',
                ], 403);
            }
        });

        // 4. Not Found Exception (404)
        $exceptions->render(function (NotFoundHttpException|ModelNotFoundException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'NOT_FOUND',
                    'message' => 'Resource tidak ditemukan.',
                ], 404);
            }
        });

        // 5. Method Not Allowed (405)
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'METHOD_NOT_ALLOWED',
                    'message' => 'Metode HTTP tidak diizinkan untuk endpoint ini.',
                ], 405);
            }
        });

        // 6. Rate Limit / Throttling (429)
        $exceptions->render(function (ThrottleRequestsException|TooManyRequestsHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $retryAfter = $e->getHeaders()['Retry-After'] ?? null;
                $message = $retryAfter
                    ? "Terlalu banyak request. Coba lagi dalam {$retryAfter} detik."
                    : 'Terlalu banyak request. Coba lagi nanti.';

                return response()->json([
                    'success' => false,
                    'error_code' => 'RATE_LIMIT_EXCEEDED',
                    'message' => $message,
                ], 429, $e->getHeaders());
            }
        });

        // 7. General HTTP Exception (4xx / 5xx)
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'HTTP_ERROR',
                    'message' => $e->getMessage() ?: 'Request tidak dapat diproses.',
                ], $e->getStatusCode(), $e->getHeaders());
            }
        });

        // 8. Server Error Fallback (500)
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'INTERNAL_ERROR',
                    'message' => config('app.debug')
                        ? $e->getMessage()
                        : 'Terjadi kesalahan pada server. Tim kami sudah diberitahu dan sedang menangani masalah ini.',
                ], 500);
            }
        });
    })->create();
