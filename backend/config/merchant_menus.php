<?php

declare(strict_types=1);

use App\Modules\MerchantPermission\Domain\Enums\PermissionCode;

return [
    [
        'key' => 'dashboard',
        'title' => 'Dashboard',
        'display_permission' => 'merchant.menu.dashboard.stats',
        'permission_code' => 'merchant.menu.dashboard.stats',
        'children' => [
            [
                'key' => 'dashboard.stats',
                'title' => 'Dashboard Stats',
                'display_permission' => 'merchant.menu.dashboard.stats',
                'permission_code' => 'merchant.menu.dashboard.stats',
                'action_permissions' => [
                    PermissionCode::DASHBOARD_STATS_VIEW->value,
                ],
                'legacy_auth_codes' => [1],
                'route' => '/merchant/dashboard',
            ],
        ],
    ],
    [
        'key' => 'marketing',
        'title' => 'Marketing',
        'display_permission' => 'merchant.menu.marketing.cards',
        'permission_code' => 'merchant.menu.marketing.cards',
        'children' => [
            [
                'key' => 'marketing.cards',
                'title' => 'Cards And Coupons',
                'display_permission' => 'merchant.menu.marketing.cards',
                'permission_code' => 'merchant.menu.marketing.cards',
                'action_permissions' => [
                    PermissionCode::MARKETING_CARD_VIEW->value,
                    PermissionCode::MARKETING_CARD_UPDATE->value,
                ],
                'legacy_auth_codes' => [11],
                'route' => '/merchant/marketing/cards',
            ],
            [
                'key' => 'marketing.recharge',
                'title' => 'Recharge Plans',
                'display_permission' => 'merchant.menu.marketing.recharge',
                'permission_code' => 'merchant.menu.marketing.recharge',
                'action_permissions' => [
                    PermissionCode::MARKETING_RECHARGE_VIEW->value,
                    PermissionCode::MARKETING_RECHARGE_UPDATE->value,
                ],
                'legacy_auth_codes' => [12],
                'route' => '/merchant/marketing/recharge',
            ],
        ],
    ],
    [
        'key' => 'reservation',
        'title' => 'Reservation Center',
        'display_permission' => 'merchant.menu.reservation.center',
        'permission_code' => 'merchant.menu.reservation.center',
        'children' => [
            [
                'key' => 'reservation.center',
                'title' => 'Reservation Manage',
                'display_permission' => 'merchant.menu.reservation.center',
                'permission_code' => 'merchant.menu.reservation.center',
                'action_permissions' => [
                    PermissionCode::RESERVATION_VIEW->value,
                    PermissionCode::RESERVATION_CANCEL->value,
                    PermissionCode::RESERVATION_START->value,
                    PermissionCode::RESERVATION_REFUND->value,
                    PermissionCode::RESERVATION_RESCHEDULE->value,
                    PermissionCode::RESERVATION_EXPORT->value,
                ],
                'legacy_auth_codes' => [],
                'route' => '/merchant/reservations',
            ],
        ],
    ],
    [
        'key' => 'store-operation',
        'title' => 'Store Operation',
        'display_permission' => 'merchant.menu.store.config',
        'permission_code' => 'merchant.menu.store.config',
        'children' => [
            [
                'key' => 'store.config',
                'title' => 'Store Config',
                'display_permission' => 'merchant.menu.store.config',
                'permission_code' => 'merchant.menu.store.config',
                'action_permissions' => [
                    PermissionCode::STORE_VIEW->value,
                    PermissionCode::STORE_UPDATE->value,
                ],
                'legacy_auth_codes' => [21],
                'route' => '/merchant/store/config',
            ],
            [
                'key' => 'pricing.rules',
                'title' => 'Pricing Rules',
                'display_permission' => 'merchant.menu.pricing.rules',
                'permission_code' => 'merchant.menu.pricing.rules',
                'action_permissions' => [
                    PermissionCode::PRICING_RULE_VIEW->value,
                    PermissionCode::PRICING_RULE_UPDATE->value,
                ],
                'legacy_auth_codes' => [20],
                'route' => '/merchant/pricing/rules',
            ],
            [
                'key' => 'member.manage',
                'title' => 'Member Manage',
                'display_permission' => 'merchant.menu.member.manage',
                'permission_code' => 'merchant.menu.member.manage',
                'action_permissions' => [
                    PermissionCode::MEMBER_VIEW->value,
                    PermissionCode::MEMBER_UPDATE->value,
                ],
                'legacy_auth_codes' => [22],
                'route' => '/merchant/member/manage',
            ],
            [
                'key' => 'visitor.manage',
                'title' => 'Visitor Manage',
                'display_permission' => 'merchant.menu.visitor.manage',
                'permission_code' => 'merchant.menu.visitor.manage',
                'action_permissions' => [
                    PermissionCode::VISITOR_VIEW->value,
                    PermissionCode::VISITOR_UPDATE->value,
                ],
                'legacy_auth_codes' => [27],
                'route' => '/merchant/visitor/manage',
            ],
            [
                'key' => 'cleaning.manage',
                'title' => 'Cleaning Manage',
                'display_permission' => 'merchant.menu.cleaning.manage',
                'permission_code' => 'merchant.menu.cleaning.manage',
                'action_permissions' => [
                    PermissionCode::CLEANING_TASK_VIEW->value,
                    PermissionCode::CLEANING_TASK_ASSIGN->value,
                ],
                'legacy_auth_codes' => [24],
                'route' => '/merchant/cleaning/manage',
            ],
            [
                'key' => 'coach.manage',
                'title' => 'Coach Manage',
                'display_permission' => 'merchant.menu.coach.manage',
                'permission_code' => 'merchant.menu.coach.manage',
                'action_permissions' => [
                    PermissionCode::COACH_VIEW->value,
                    PermissionCode::COACH_UPDATE->value,
                ],
                'legacy_auth_codes' => [25],
                'route' => '/merchant/coach/manage',
            ],
            [
                'key' => 'coach.orders',
                'title' => 'Coach Orders',
                'display_permission' => 'merchant.menu.coach.orders',
                'permission_code' => 'merchant.menu.coach.orders',
                'action_permissions' => [
                    PermissionCode::COACH_ORDER_VIEW->value,
                    PermissionCode::COACH_ORDER_UPDATE->value,
                ],
                'legacy_auth_codes' => [26],
                'route' => '/merchant/coach/orders',
            ],
            [
                'key' => 'room.manage',
                'title' => 'Room Manage',
                'display_permission' => 'merchant.menu.room.manage',
                'permission_code' => 'merchant.menu.room.manage',
                'action_permissions' => [
                    PermissionCode::ROOM_VIEW->value,
                    PermissionCode::ROOM_UPDATE->value,
                ],
                'legacy_auth_codes' => [31],
                'route' => '/merchant/room/manage',
            ],
            [
                'key' => 'store.taini_notice',
                'title' => 'Taini Notice Config',
                'display_permission' => 'merchant.menu.store.taini_notice',
                'permission_code' => 'merchant.menu.store.taini_notice',
                'action_permissions' => [
                    PermissionCode::STORE_TAINI_NOTICE_VIEW->value,
                    PermissionCode::STORE_TAINI_NOTICE_UPDATE->value,
                ],
                'legacy_auth_codes' => [36],
                'route' => '/merchant/store/taini-notice',
            ],
        ],
    ],
    [
        'key' => 'device',
        'title' => 'Device',
        'display_permission' => 'merchant.menu.device.public',
        'permission_code' => 'merchant.menu.device.public',
        'children' => [
            [
                'key' => 'device.public',
                'title' => 'Public Device',
                'display_permission' => 'merchant.menu.device.public',
                'permission_code' => 'merchant.menu.device.public',
                'action_permissions' => [
                    PermissionCode::DEVICE_PUBLIC_VIEW->value,
                    PermissionCode::DEVICE_PUBLIC_UPDATE->value,
                ],
                'legacy_auth_codes' => [32],
                'route' => '/merchant/device/public',
            ],
            [
                'key' => 'device.video',
                'title' => 'Video Device',
                'display_permission' => 'merchant.menu.device.video',
                'permission_code' => 'merchant.menu.device.video',
                'action_permissions' => [
                    PermissionCode::DEVICE_VIDEO_VIEW->value,
                    PermissionCode::DEVICE_VIDEO_UPDATE->value,
                ],
                'legacy_auth_codes' => [33],
                'route' => '/merchant/device/video',
            ],
            [
                'key' => 'device.access',
                'title' => 'Access Device',
                'display_permission' => 'merchant.menu.device.access',
                'permission_code' => 'merchant.menu.device.access',
                'action_permissions' => [
                    PermissionCode::DEVICE_ACCESS_VIEW->value,
                    PermissionCode::DEVICE_ACCESS_UPDATE->value,
                ],
                'legacy_auth_codes' => [34],
                'route' => '/merchant/device/access',
            ],
            [
                'key' => 'device.cupboard',
                'title' => 'Cupboard Device',
                'display_permission' => 'merchant.menu.device.cupboard',
                'permission_code' => 'merchant.menu.device.cupboard',
                'action_permissions' => [
                    PermissionCode::DEVICE_CUPBOARD_VIEW->value,
                    PermissionCode::DEVICE_CUPBOARD_UPDATE->value,
                ],
                'legacy_auth_codes' => [35],
                'route' => '/merchant/device/cupboard',
            ],
            [
                'key' => 'device.k500',
                'title' => 'K500',
                'display_permission' => 'merchant.menu.device.k500',
                'permission_code' => 'merchant.menu.device.k500',
                'action_permissions' => [
                    PermissionCode::DEVICE_K500_VIEW->value,
                    PermissionCode::DEVICE_K500_UPDATE->value,
                ],
                'legacy_auth_codes' => [37],
                'route' => '/merchant/device/k500',
            ],
            [
                'key' => 'device.debug',
                'title' => 'Device Debug',
                'display_permission' => 'merchant.menu.device.debug',
                'permission_code' => 'merchant.menu.device.debug',
                'action_permissions' => [
                    PermissionCode::DEVICE_DEBUG_VIEW->value,
                    PermissionCode::DEVICE_DEBUG_MANAGE->value,
                ],
                'legacy_auth_codes' => [38],
                'route' => '/merchant/device/debug',
            ],
        ],
    ],
];
