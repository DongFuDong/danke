<?php

declare(strict_types=1);

namespace App\Modules\System\Http\Middleware;

use App\Modules\System\Application\Services\AdminAuthService;
use Closure;
use Illuminate\Http\Request;

final readonly class AdminAuthMiddleware
{
    public function __construct(
        private AdminAuthService $authService,
    ) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $context = $this->authService->resolveToken($request->bearerToken());

        $request->attributes->set('admin_context', $context);
        $request->attributes->set('admin_account', $context->accountArray());
        $request->attributes->set('admin_role', $context->roleArray());
        $request->attributes->set('admin_permissions', $context->permissionSummary->permissions);
        $request->attributes->set('admin_permission_summary', $context->permissionSummary->toArray());
        $request->attributes->set('admin_data_scope', $context->dataScope->toArray());

        return $next($request);
    }
}
