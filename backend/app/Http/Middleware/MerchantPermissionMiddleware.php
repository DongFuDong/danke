<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Modules\MerchantPermission\Application\Services\PermissionChecker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MerchantPermissionMiddleware
{
    public function __construct(
        private readonly PermissionChecker $permissionChecker
    ) {
    }

    public function handle(Request $request, Closure $next, string ...$requiredPermissions): Response
    {
        $grantedPermissions = $request->attributes->get('merchant_permissions', []);

        if (! is_array($grantedPermissions)) {
            $grantedPermissions = [];
        }

        $normalizedPermissions = array_values(array_filter(
            array_map(static fn (mixed $permission): string => is_string($permission) ? trim($permission) : '', $grantedPermissions),
            static fn (string $permission): bool => $permission !== ''
        ));

        if ($requiredPermissions !== []) {
            $this->permissionChecker->authorizeAny(
                $normalizedPermissions,
                $requiredPermissions
            );
        }

        return $next($request);
    }
}
