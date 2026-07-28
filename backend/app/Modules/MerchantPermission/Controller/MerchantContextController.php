<?php

declare(strict_types=1);

namespace App\Modules\MerchantPermission\Controller;

use App\Http\Controllers\Controller;
use App\Modules\MerchantAccount\Application\Services\MerchantAuthService;
use App\Modules\MerchantPermission\Application\Services\MerchantMenuService;
use App\Modules\MerchantPermission\Application\Services\MerchantPermissionService;
use App\Modules\StoreCenter\Application\Services\StoreApplicationService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantContextController extends Controller
{
    public function __construct(
        private readonly MerchantAuthService $merchantAuthService,
        private readonly MerchantPermissionService $merchantPermissionService,
        private readonly MerchantMenuService $merchantMenuService,
        private readonly StoreApplicationService $storeApplicationService,
    ) {
    }

    public function context(Request $request): JsonResponse
    {
        if (! $request->bearerToken()) {
            return ApiResponse::error(
                code: 100001,
                message: 'unauthorized',
                status: 401,
            );
        }

        $context = $this->merchantAuthService->restoreContext([
            'token' => (string) $request->bearerToken(),
            'session_id' => (string) $request->header('X-Session-Id', ''),
            'store_id' => $request->query('store_id')
                ?? $request->header('X-Store-Id')
                ?? $request->attributes->get('current_store_id'),
            'position_code' => $request->query('position_code'),
        ]);

        $permissionCodes = is_array($context['permissionSummary']['permissionCodes'] ?? null)
            ? $context['permissionSummary']['permissionCodes']
            : [];
        $permissionCatalog = $this->merchantPermissionService->permissionCatalog();
        $permissions = array_values(array_filter(
            $permissionCatalog,
            static fn (array $item): bool => in_array((string) ($item['code'] ?? ''), $permissionCodes, true)
        ));

        $menuPermissions = array_values(array_filter(
            $permissionCodes,
            static fn (string $code): bool => str_starts_with($code, 'merchant.menu.')
        ));
        $actionPermissions = array_values(array_filter(
            $permissionCodes,
            static fn (string $code): bool => ! str_starts_with($code, 'merchant.menu.')
        ));

        if (! isset($context['permissionSummary']) || ! is_array($context['permissionSummary'])) {
            $context['permissionSummary'] = [];
        }

        $context['permissionSummary']['authList'] = $context['permissionSummary']['authList'] ?? [];
        $context['permissionSummary']['auth_list'] = $context['permissionSummary']['authList'];
        $context['permissionSummary']['permissionCodes'] = $permissionCodes;
        $context['permissionSummary']['permission_codes'] = $permissionCodes;
        $context['permissionSummary']['menuPermissions'] = $menuPermissions;
        $context['permissionSummary']['menu_permissions'] = $menuPermissions;
        $context['permissionSummary']['actionPermissions'] = $actionPermissions;
        $context['permissionSummary']['action_permissions'] = $actionPermissions;
        $context['permissionSummary']['permissions'] = $permissions;
        $context['permissionSummary']['menus'] = $this->normalizeMenus($this->merchantMenuService->tree());

        return ApiResponse::success($context);
    }

    public function currentStore(Request $request): JsonResponse
    {
        $currentStoreId = (int) (
            $request->attributes->get('current_store_id')
            ?? $request->header('X-Store-Id')
            ?? $request->query('store_id')
            ?? 4
        );

        try {
            $currentStore = $this->storeApplicationService->merchantShow($currentStoreId);
        } catch (\Throwable) {
            $currentStore = $this->storeApplicationService->merchantShow(4);
        }

        return ApiResponse::success($currentStore);
    }

    public function permissions(Request $request): JsonResponse
    {
        $positionCode = trim((string) $request->query('position_code', 'store_manager'));
        $permissionCodes = $this->merchantAuthService->permissionCodesForPosition($positionCode);
        $permissionCatalog = $this->merchantPermissionService->permissionCatalog();

        $items = array_values(array_filter(
            $permissionCatalog,
            static fn (array $item): bool => in_array((string) ($item['code'] ?? ''), $permissionCodes, true)
        ));

        return ApiResponse::success($items);
    }

    public function menus(): JsonResponse
    {
        return ApiResponse::success($this->normalizeMenus($this->merchantMenuService->tree()));
    }

    /**
     * @param array<string, mixed> $payload
     * @return list<array<string, mixed>>
     */
    private function normalizeMenus(array $payload): array
    {
        $menus = $payload['menus'] ?? [];
        if (! is_array($menus)) {
            return [];
        }

        return array_values(array_filter(
            array_map(function (mixed $item): ?array {
                if (! is_array($item)) {
                    return null;
                }

                return [
                    'key' => (string) ($item['key'] ?? ''),
                    'title' => (string) ($item['title'] ?? ''),
                    'route' => (string) ($item['route'] ?? ''),
                    'permission_code' => (string) ($item['permission_code'] ?? ''),
                    'permissionCode' => (string) ($item['permission_code'] ?? ''),
                    'children' => is_array($item['children'] ?? null) ? $item['children'] : [],
                ];
            }, $menus),
            static fn (?array $item): bool => $item !== null && $item['key'] !== ''
        ));
    }
}
