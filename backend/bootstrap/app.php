<?php

use App\Http\Middleware\CurrentStoreMiddleware;
use App\Http\Middleware\MerchantPermissionMiddleware;
use App\Modules\System\Http\Middleware\AdminAuthMiddleware;
use App\Modules\System\Http\Middleware\AdminDataScopeMiddleware;
use App\Modules\System\Http\Middleware\AdminPermissionMiddleware;
use App\Shared\Exceptions\ApiException;
use App\Shared\Http\Middleware\ForceJsonResponse;
use App\Shared\Http\Middleware\RequestTraceId;
use App\Shared\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

if ($storagePath = ($_SERVER['SUPEREGGSHELL_LARAVEL_STORAGE_PATH'] ?? $_ENV['SUPEREGGSHELL_LARAVEL_STORAGE_PATH'] ?? null)) {
    putenv('LARAVEL_STORAGE_PATH='.$storagePath);
    $_SERVER['LARAVEL_STORAGE_PATH'] = $storagePath;
    $_ENV['LARAVEL_STORAGE_PATH'] = $storagePath;
}

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/open.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: '',
        then: function (): void {
            require __DIR__.'/../routes/admin.php';
            require __DIR__.'/../routes/merchant.php';
            require __DIR__.'/../routes/user.php';
            require __DIR__.'/../routes/callback.php';
            require __DIR__.'/../routes/legacy_merchant_compat.php';
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(HandleCors::class);

        $middleware->api(prepend: [
            ForceJsonResponse::class,
            RequestTraceId::class,
        ]);

        $middleware->alias([
            'admin.auth' => AdminAuthMiddleware::class,
            'admin.data_scope' => AdminDataScopeMiddleware::class,
            'admin.permission' => AdminPermissionMiddleware::class,
            'merchant.current_store' => CurrentStoreMiddleware::class,
            'merchant.permission' => MerchantPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function (Request $request): bool {
            return $request->expectsJson()
                || $request->is('api/*')
                || $request->is('up');
        });

        $exceptions->context(function (): array {
            return [
                'trace_id' => ApiResponse::traceId(),
            ];
        });

        $exceptions->respond(function (Response $response): Response {
            if (! $response instanceof JsonResponse) {
                return $response;
            }

            $original = $response->getOriginalContent();

            if (is_array($original) && array_key_exists('trace_id', $original) && array_key_exists('code', $original)) {
                return $response;
            }

            $status = $response->getStatusCode();

            return ApiResponse::error(
                code: $status >= 500 ? 199999 : $status * 1000,
                message: Response::$statusTexts[$status] ?? 'error',
                status: $status,
            );
        });

        $exceptions->render(function (ValidationException $exception, Request $request): JsonResponse {
            return ApiResponse::validation(
                errors: $exception->errors(),
                message: '参数校验失败',
            );
        });

        $exceptions->render(function (HttpResponseException $exception, Request $request): JsonResponse|Response {
            $response = $exception->getResponse();

            if ($response instanceof JsonResponse) {
                return $response;
            }

            return ApiResponse::error(
                code: 120000,
                message: '请求处理失败',
                status: $response->getStatusCode(),
            );
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request): JsonResponse {
            return ApiResponse::error(
                code: 100001,
                message: '未登录或登录已失效',
                status: Response::HTTP_UNAUTHORIZED,
            );
        });

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request): JsonResponse {
            return ApiResponse::error(
                code: 120429,
                message: '请求过于频繁',
                status: Response::HTTP_TOO_MANY_REQUESTS,
            );
        });

        $exceptions->render(function (TokenMismatchException $exception, Request $request): JsonResponse {
            return ApiResponse::error(
                code: 100003,
                message: '会话已过期，请重新提交请求',
                status: Response::HTTP_UNAUTHORIZED,
            );
        });

        $exceptions->render(function (NotFoundHttpException $exception, Request $request): JsonResponse {
            return ApiResponse::error(
                code: 140404,
                message: '接口或资源不存在',
                status: Response::HTTP_NOT_FOUND,
            );
        });

        $exceptions->render(function (ApiException $exception, Request $request): JsonResponse {
            return ApiResponse::error(
                code: $exception->errorCode(),
                message: $exception->getMessage(),
                status: $exception->status(),
                errors: $exception->errors(),
                data: $exception->data(),
            );
        });

        $exceptions->render(function (Throwable $exception, Request $request): JsonResponse {
            $status = $exception instanceof HttpExceptionInterface
                ? $exception->getStatusCode()
                : Response::HTTP_INTERNAL_SERVER_ERROR;

            $message = $status >= 500
                ? '服务端异常'
                : ($exception->getMessage() !== '' ? $exception->getMessage() : (Response::$statusTexts[$status] ?? 'error'));

            return ApiResponse::error(
                code: $status >= 500 ? 199999 : ($status * 1000),
                message: $message,
                status: $status,
                data: app()->hasDebugModeEnabled() ? [
                    'exception' => get_class($exception),
                ] : null,
            );
        });
    })->create();

if ($storagePath) {
    $app->useStoragePath($storagePath);
}

if ($bootstrapPath = ($_SERVER['SUPEREGGSHELL_LARAVEL_BOOTSTRAP_PATH'] ?? $_ENV['SUPEREGGSHELL_LARAVEL_BOOTSTRAP_PATH'] ?? null)) {
    $app->useBootstrapPath($bootstrapPath);
}

return $app;
