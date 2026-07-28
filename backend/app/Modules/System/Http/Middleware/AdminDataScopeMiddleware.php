<?php

declare(strict_types=1);

namespace App\Modules\System\Http\Middleware;

use App\Modules\System\Domain\DTO\AdminAccountContext;
use App\Shared\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AdminDataScopeMiddleware
{
    public function handle(Request $request, Closure $next): mixed
    {
        $context = $request->attributes->get('admin_context');

        if (! $context instanceof AdminAccountContext) {
            throw new ApiException(100001, '未登录或登录已失效', Response::HTTP_UNAUTHORIZED);
        }

        $franchiseeId = $this->readFirst($request, ['franchisee_id', 'franchiseeId']);
        $storeId = $this->readFirst($request, ['store_id', 'storeId']);

        if (! $context->dataScope->canAccessFranchisee($franchiseeId)) {
            throw $this->scopeException('franchisee', $franchiseeId, $context);
        }

        if (! $context->dataScope->canAccessStore($storeId)) {
            throw $this->scopeException('store', $storeId, $context);
        }

        return $next($request);
    }

    /**
     * @param array<int, string> $keys
     */
    private function readFirst(Request $request, array $keys): string|int|null
    {
        foreach ($keys as $key) {
            $value = $request->route($key) ?? $request->query($key) ?? $request->input($key);

            if ($value !== null && $value !== '') {
                return is_numeric($value) ? (int) $value : (string) $value;
            }
        }

        return null;
    }

    private function scopeException(string $scopeType, string|int|null $scopeId, AdminAccountContext $context): ApiException
    {
        return new ApiException(
            errorCode: 140303,
            message: '数据范围越权',
            status: Response::HTTP_FORBIDDEN,
            errors: [
                'scope_type' => $scopeType,
                'scope_id' => $scopeId,
                'allowed_scope' => $context->dataScope->toArray(),
            ],
        );
    }
}
