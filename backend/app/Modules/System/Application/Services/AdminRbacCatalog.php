<?php

declare(strict_types=1);

namespace App\Modules\System\Application\Services;

use App\Modules\System\Domain\DTO\AdminDataScope;
use App\Modules\System\Domain\Enums\AdminPermissionCode as P;
use App\Modules\System\Domain\Enums\AdminRoleCode;

final class AdminRbacCatalog
{
    /**
     * @return array<int, string>
     */
    public function permissionsForRole(AdminRoleCode $role): array
    {
        return match ($role) {
            AdminRoleCode::ADMINISTRATOR => P::all(),
            AdminRoleCode::OPERATOR => [
                P::MENU_DASHBOARD,
                P::MENU_FRANCHISEE,
                P::MENU_STORE,
                P::MENU_ROOM,
                P::MENU_ORDER,
                P::MENU_ANALYSIS,
                P::MENU_USER,
                P::MENU_CONTENT,
                P::PAGE_DASHBOARD,
                P::PAGE_FRANCHISEE,
                P::PAGE_STORE,
                P::PAGE_ROOM,
                P::PAGE_ORDER,
                P::PAGE_ANALYSIS,
                P::PAGE_USER,
                P::PAGE_MERCHANT_COLLABORATION,
                P::PAGE_CONTENT,
                P::ACTION_STORE_UPDATE,
                P::ACTION_ROOM_UPDATE,
                P::ACTION_ORDER_EXCEPTION,
                P::ACTION_CONTENT_PUBLISH,
            ],
            AdminRoleCode::CUSTOMER_SERVICE => [
                P::MENU_DASHBOARD,
                P::MENU_STORE,
                P::MENU_ORDER,
                P::MENU_USER,
                P::MENU_CONTENT,
                P::PAGE_DASHBOARD,
                P::PAGE_STORE,
                P::PAGE_ORDER,
                P::PAGE_USER,
                P::PAGE_MERCHANT_COLLABORATION,
                P::PAGE_CONTENT,
                P::ACTION_ORDER_EXCEPTION,
            ],
            AdminRoleCode::FINANCE => [
                P::MENU_DASHBOARD,
                P::MENU_ORDER,
                P::MENU_FINANCE,
                P::MENU_USER,
                P::PAGE_DASHBOARD,
                P::PAGE_ORDER,
                P::PAGE_FINANCE,
                P::PAGE_USER,
                P::PAGE_MERCHANT_COLLABORATION,
                P::ACTION_REFUND_REVIEW,
                P::ACTION_WITHDRAW_REVIEW,
            ],
            AdminRoleCode::DEVICE_OPERATOR => [
                P::MENU_DASHBOARD,
                P::MENU_STORE,
                P::MENU_DEVICE,
                P::MENU_MERCHANT_COLLABORATION,
                P::PAGE_DASHBOARD,
                P::PAGE_STORE,
                P::PAGE_DEVICE,
                P::PAGE_MERCHANT_COLLABORATION,
                P::ACTION_DEVICE_OPERATE,
            ],
            AdminRoleCode::DATA_ANALYST => [
                P::MENU_DASHBOARD,
                P::MENU_ANALYSIS,
                P::MENU_CONTENT,
                P::PAGE_DASHBOARD,
                P::PAGE_ANALYSIS,
                P::PAGE_MERCHANT_COLLABORATION,
                P::PAGE_CONTENT,
                P::ACTION_ANALYSIS_EXPORT,
                P::ACTION_CONTENT_PUBLISH,
            ],
        };
    }

    public function defaultScopeForRole(AdminRoleCode $role): AdminDataScope
    {
        return match ($role) {
            AdminRoleCode::ADMINISTRATOR,
            AdminRoleCode::OPERATOR,
            AdminRoleCode::FINANCE,
            AdminRoleCode::DEVICE_OPERATOR,
            AdminRoleCode::DATA_ANALYST => AdminDataScope::platform(),
            AdminRoleCode::CUSTOMER_SERVICE => AdminDataScope::stores([1, 2, 3], [1]),
        };
    }

    public function resolveRole(string $value): AdminRoleCode
    {
        return AdminRoleCode::tryFrom($value) ?? match (strtolower($value)) {
            'admin', 'administrator', 'platform_admin' => AdminRoleCode::ADMINISTRATOR,
            'operator', 'operation', 'platform_operator' => AdminRoleCode::OPERATOR,
            'service', 'customer_service', 'platform_customer_service' => AdminRoleCode::CUSTOMER_SERVICE,
            'finance', 'platform_finance' => AdminRoleCode::FINANCE,
            'device', 'device_operator' => AdminRoleCode::DEVICE_OPERATOR,
            'analysis', 'analyst', 'data_analyst' => AdminRoleCode::DATA_ANALYST,
            default => AdminRoleCode::ADMINISTRATOR,
        };
    }
}
