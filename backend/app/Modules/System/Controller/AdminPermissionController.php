<?php

declare(strict_types=1);

namespace App\Modules\System\Controller;

use App\Modules\System\Application\Services\AdminRbacCatalog;
use App\Modules\System\Domain\Enums\AdminPermissionCode;
use App\Modules\System\Domain\Enums\AdminRoleCode;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

final readonly class AdminPermissionController
{
    public function __construct(
        private AdminRbacCatalog $rbacCatalog,
    ) {}

    public function catalog(): JsonResponse
    {
        $roles = [];

        foreach (AdminRoleCode::cases() as $role) {
            $roles[] = [
                'code' => $role->value,
                'name' => $role->label(),
                'permissions' => $this->rbacCatalog->permissionsForRole($role),
                'default_data_scope' => $this->rbacCatalog->defaultScopeForRole($role)->toArray(),
            ];
        }

        return ApiResponse::success([
            'roles' => $roles,
            'permissions' => AdminPermissionCode::all(),
            'permission_layers' => ['menu.*', 'page.*', 'action.*'],
            'data_scope_levels' => ['platform', 'franchisee', 'store'],
        ]);
    }

    public function probe(): JsonResponse
    {
        return ApiResponse::success([
            'allowed' => true,
        ]);
    }
}
