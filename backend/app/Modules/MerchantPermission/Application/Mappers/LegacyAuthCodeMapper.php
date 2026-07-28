<?php

declare(strict_types=1);

namespace App\Modules\MerchantPermission\Application\Mappers;

use App\Modules\MerchantPermission\Domain\Enums\PermissionCode;

class LegacyAuthCodeMapper
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        return [
            1 => $this->entry(
                1,
                'Dashboard stats',
                ['merchant.menu.dashboard.stats', PermissionCode::DASHBOARD_STATS_VIEW->value]
            ),
            11 => $this->entry(
                11,
                'Card and coupon config',
                ['merchant.menu.marketing.cards', PermissionCode::MARKETING_CARD_VIEW->value, PermissionCode::MARKETING_CARD_UPDATE->value]
            ),
            12 => $this->entry(
                12,
                'Recharge plan config',
                ['merchant.menu.marketing.recharge', PermissionCode::MARKETING_RECHARGE_VIEW->value, PermissionCode::MARKETING_RECHARGE_UPDATE->value]
            ),
            20 => $this->entry(
                20,
                'Pricing rules',
                ['merchant.menu.pricing.rules', PermissionCode::PRICING_RULE_VIEW->value, PermissionCode::PRICING_RULE_UPDATE->value]
            ),
            21 => $this->entry(
                21,
                'Store config',
                ['merchant.menu.store.config', PermissionCode::STORE_VIEW->value, PermissionCode::STORE_UPDATE->value]
            ),
            22 => $this->entry(
                22,
                'Member manage',
                ['merchant.menu.member.manage', PermissionCode::MEMBER_VIEW->value, PermissionCode::MEMBER_UPDATE->value]
            ),
            24 => $this->entry(
                24,
                'Cleaning manage',
                ['merchant.menu.cleaning.manage', PermissionCode::CLEANING_TASK_VIEW->value, PermissionCode::CLEANING_TASK_ASSIGN->value]
            ),
            25 => $this->entry(
                25,
                'Coach manage',
                ['merchant.menu.coach.manage', PermissionCode::COACH_VIEW->value, PermissionCode::COACH_UPDATE->value]
            ),
            26 => $this->entry(
                26,
                'Coach orders',
                ['merchant.menu.coach.orders', PermissionCode::COACH_ORDER_VIEW->value, PermissionCode::COACH_ORDER_UPDATE->value]
            ),
            27 => $this->entry(
                27,
                'Visitor manage',
                ['merchant.menu.visitor.manage', PermissionCode::VISITOR_VIEW->value, PermissionCode::VISITOR_UPDATE->value]
            ),
            31 => $this->entry(
                31,
                'Room manage',
                ['merchant.menu.room.manage', PermissionCode::ROOM_VIEW->value, PermissionCode::ROOM_UPDATE->value]
            ),
            32 => $this->entry(
                32,
                'Public device manage',
                ['merchant.menu.device.public', PermissionCode::DEVICE_PUBLIC_VIEW->value, PermissionCode::DEVICE_PUBLIC_UPDATE->value]
            ),
            33 => $this->entry(
                33,
                'Video device manage',
                ['merchant.menu.device.video', PermissionCode::DEVICE_VIDEO_VIEW->value, PermissionCode::DEVICE_VIDEO_UPDATE->value]
            ),
            34 => $this->entry(
                34,
                'Access device manage',
                ['merchant.menu.device.access', PermissionCode::DEVICE_ACCESS_VIEW->value, PermissionCode::DEVICE_ACCESS_UPDATE->value]
            ),
            35 => $this->entry(
                35,
                'Cupboard device manage',
                ['merchant.menu.device.cupboard', PermissionCode::DEVICE_CUPBOARD_VIEW->value, PermissionCode::DEVICE_CUPBOARD_UPDATE->value]
            ),
            36 => $this->entry(
                36,
                'Taini notice config',
                ['merchant.menu.store.taini_notice', PermissionCode::STORE_TAINI_NOTICE_VIEW->value, PermissionCode::STORE_TAINI_NOTICE_UPDATE->value]
            ),
            37 => $this->entry(
                37,
                'K500 manage',
                ['merchant.menu.device.k500', PermissionCode::DEVICE_K500_VIEW->value, PermissionCode::DEVICE_K500_UPDATE->value]
            ),
            38 => $this->entry(
                38,
                'Device debug',
                ['merchant.menu.device.debug', PermissionCode::DEVICE_DEBUG_VIEW->value, PermissionCode::DEVICE_DEBUG_MANAGE->value]
            ),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function map(int $legacyCode): ?array
    {
        return $this->all()[$legacyCode] ?? null;
    }

    /**
     * @param list<string> $permissionCodes
     * @return array<string, mixed>
     */
    private function entry(int $legacyCode, string $label, array $permissionCodes): array
    {
        $menuPermissions = array_values(array_filter(
            $permissionCodes,
            static fn (string $permissionCode): bool => str_starts_with($permissionCode, 'merchant.menu.')
        ));
        $actionPermissions = array_values(array_filter(
            $permissionCodes,
            static fn (string $permissionCode): bool => ! str_starts_with($permissionCode, 'merchant.menu.')
        ));

        return [
            'legacy_code' => $legacyCode,
            'label' => $label,
            'permission_codes' => $permissionCodes,
            'menu_permissions' => $menuPermissions,
            'action_permissions' => $actionPermissions,
            'menu_and_action_are_separate' => true,
        ];
    }
}
