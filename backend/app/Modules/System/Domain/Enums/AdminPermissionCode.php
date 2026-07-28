<?php

declare(strict_types=1);

namespace App\Modules\System\Domain\Enums;

final class AdminPermissionCode
{
    public const MENU_DASHBOARD = 'menu.dashboard';
    public const MENU_FRANCHISEE = 'menu.franchisee';
    public const MENU_STORE = 'menu.store';
    public const MENU_ROOM = 'menu.room';
    public const MENU_ORDER = 'menu.order';
    public const MENU_FINANCE = 'menu.finance';
    public const MENU_DEVICE = 'menu.device';
    public const MENU_ANALYSIS = 'menu.analysis';
    public const MENU_SYSTEM = 'menu.system';
    public const MENU_USER = 'menu.user';
    public const MENU_MERCHANT_COLLABORATION = 'menu.merchant.collaboration';
    public const MENU_CONTENT = 'menu.content';

    public const PAGE_DASHBOARD = 'page.dashboard';
    public const PAGE_FRANCHISEE = 'page.franchisee';
    public const PAGE_STORE = 'page.store';
    public const PAGE_ROOM = 'page.room';
    public const PAGE_ORDER = 'page.order';
    public const PAGE_FINANCE = 'page.finance';
    public const PAGE_DEVICE = 'page.device';
    public const PAGE_ANALYSIS = 'page.analysis';
    public const PAGE_SYSTEM = 'page.system';
    public const PAGE_USER = 'page.user';
    public const PAGE_MERCHANT_COLLABORATION = 'page.merchant.collaboration';
    public const PAGE_CONTENT = 'page.content';

    public const ACTION_ROLE_MANAGE = 'action.role.manage';
    public const ACTION_STORE_UPDATE = 'action.store.update';
    public const ACTION_ROOM_UPDATE = 'action.room.update';
    public const ACTION_ORDER_EXCEPTION = 'action.order.exception';
    public const ACTION_REFUND_REVIEW = 'action.refund.review';
    public const ACTION_WITHDRAW_REVIEW = 'action.withdraw.review';
    public const ACTION_DEVICE_OPERATE = 'action.device.operate';
    public const ACTION_ANALYSIS_EXPORT = 'action.analysis.export';
    public const ACTION_CONTENT_PUBLISH = 'action.content.publish';

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [
            self::MENU_DASHBOARD,
            self::MENU_FRANCHISEE,
            self::MENU_STORE,
            self::MENU_ROOM,
            self::MENU_ORDER,
            self::MENU_FINANCE,
            self::MENU_DEVICE,
            self::MENU_ANALYSIS,
            self::MENU_SYSTEM,
            self::MENU_USER,
            self::MENU_MERCHANT_COLLABORATION,
            self::MENU_CONTENT,
            self::PAGE_DASHBOARD,
            self::PAGE_FRANCHISEE,
            self::PAGE_STORE,
            self::PAGE_ROOM,
            self::PAGE_ORDER,
            self::PAGE_FINANCE,
            self::PAGE_DEVICE,
            self::PAGE_ANALYSIS,
            self::PAGE_SYSTEM,
            self::PAGE_USER,
            self::PAGE_MERCHANT_COLLABORATION,
            self::PAGE_CONTENT,
            self::ACTION_ROLE_MANAGE,
            self::ACTION_STORE_UPDATE,
            self::ACTION_ROOM_UPDATE,
            self::ACTION_ORDER_EXCEPTION,
            self::ACTION_REFUND_REVIEW,
            self::ACTION_WITHDRAW_REVIEW,
            self::ACTION_DEVICE_OPERATE,
            self::ACTION_ANALYSIS_EXPORT,
            self::ACTION_CONTENT_PUBLISH,
        ];
    }
}
