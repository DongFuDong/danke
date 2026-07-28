<?php

declare(strict_types=1);

namespace App\Modules\MerchantPermission\Controller;

use App\Http\Controllers\Controller;
use App\Modules\MerchantPermission\Application\Services\MerchantPermissionService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PermissionController extends Controller
{
    public function __construct(
        private readonly MerchantPermissionService $merchantPermissionService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success($this->merchantPermissionService->index($request->query()));
    }

    public function permissions(Request $request): JsonResponse
    {
        return ApiResponse::success($this->merchantPermissionService->permissionCatalog($request->query()));
    }

    public function roles(Request $request): JsonResponse
    {
        return ApiResponse::success($this->merchantPermissionService->roleTemplates($request->query()));
    }

    public function roleDetail(int $roleId): JsonResponse
    {
        return ApiResponse::success($this->merchantPermissionService->roleDetail($roleId));
    }

    public function updateRole(Request $request, int $roleId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'role_name' => ['required', 'string', 'max:128'],
            'role_scope' => ['nullable', 'string', 'max:32'],
            'status' => ['nullable', 'string', Rule::in(['active', 'disabled'])],
            'description' => ['nullable', 'string', 'max:1000'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'min:1'],
        ])->validate();

        return ApiResponse::success(
            $this->merchantPermissionService->updateRole($roleId, $validated),
            'merchant role updated'
        );
    }

    public function legacyMap(): JsonResponse
    {
        return ApiResponse::success($this->merchantPermissionService->legacyMap());
    }
}
