<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\MerchantPermissionMiddleware;
use App\Modules\MerchantPermission\Application\Services\PermissionChecker;
use App\Shared\Exceptions\ApiException;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class MerchantPermissionMiddlewareTest extends TestCase
{
    public function test_middleware_allows_request_when_required_permission_is_present(): void
    {
        $middleware = new MerchantPermissionMiddleware(new PermissionChecker());
        $request = Request::create('/api/test/merchant-permission/store-update', 'GET');
        $request->attributes->set('merchant_permissions', ['store.view', 'store.update']);

        $response = $middleware->handle(
            $request,
            static fn (): JsonResponse => new JsonResponse([
                'code' => 0,
                'message' => 'success',
                'data' => ['allowed' => true],
            ]),
            'store.update'
        );

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(true, $payload['data']['allowed']);
    }

    public function test_middleware_returns_unified_permission_error_code_when_denied(): void
    {
        $middleware = new MerchantPermissionMiddleware(new PermissionChecker());
        $request = Request::create('/api/test/merchant-permission/store-update-denied', 'GET');
        $request->attributes->set('merchant_permissions', ['store.view']);

        try {
            $middleware->handle(
                $request,
                static fn (): JsonResponse => new JsonResponse(['code' => 0]),
                'store.update'
            );
            $this->fail('Expected permission middleware to reject the request.');
        } catch (ApiException $exception) {
            $this->assertSame(140301, $exception->errorCode());
            $this->assertSame(Response::HTTP_FORBIDDEN, $exception->status());
            $this->assertSame(['store.update'], $exception->errors()['required_permissions'] ?? []);
        }
    }
}
