<?php

declare(strict_types=1);

namespace App\Modules\System\Http\Middleware;

use App\Modules\System\Domain\DTO\AdminAccountContext;
use App\Shared\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AdminPermissionMiddleware
{
    public function handle(Request $request, Closure $next, string ...$permissions): mixed
    {
        $context = $request->attributes->get('admin_context');

        if (! $context instanceof AdminAccountContext) {
            throw new ApiException(100001, '未登录或登录已失效', Response::HTTP_UNAUTHORIZED);
        }

        $required = array_values(array_filter(
            array_map(static fn (string $permission): string => trim($permission), $permissions),
            static fn (string $permission): bool => $permission !== ''
        ));

        foreach ($required as $permission) {
            if ($context->permissionSummary->has($permission)) {
                return $next($request);
            }
        }

        throw new ApiException(
            errorCode: 140301,
            message: '无权限访问该后台资源',
            status: Response::HTTP_FORBIDDEN,
            errors: [
                'required_permissions' => $required,
                'current_permissions' => $context->permissionSummary->permissions,
            ],
        );
    }
}
