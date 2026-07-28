<?php

declare(strict_types=1);

namespace App\Modules\MerchantPermission\Domain\Enums;

enum PermissionCode: string
{
    case DASHBOARD_STATS_VIEW = 'dashboard.stats.view';
    case STORE_VIEW = 'store.view';
    case STORE_UPDATE = 'store.update';
    case ORDER_REFUND = 'order.refund';
    case MARKETING_CARD_VIEW = 'marketing.card.view';
    case MARKETING_CARD_UPDATE = 'marketing.card.update';
    case MARKETING_RECHARGE_VIEW = 'marketing.recharge.view';
    case MARKETING_RECHARGE_UPDATE = 'marketing.recharge.update';
    case PRICING_RULE_VIEW = 'pricing.rule.view';
    case PRICING_RULE_UPDATE = 'pricing.rule.update';
    case MEMBER_VIEW = 'member.view';
    case MEMBER_UPDATE = 'member.update';
    case CLEANING_TASK_VIEW = 'cleaning.task.view';
    case CLEANING_TASK_ASSIGN = 'cleaning.task.assign';
    case COACH_VIEW = 'coach.view';
    case COACH_UPDATE = 'coach.update';
    case COACH_ORDER_VIEW = 'coach.order.view';
    case COACH_ORDER_UPDATE = 'coach.order.update';
    case VISITOR_VIEW = 'visitor.view';
    case VISITOR_UPDATE = 'visitor.update';
    case ROOM_VIEW = 'room.view';
    case ROOM_UPDATE = 'room.update';
    case DEVICE_PUBLIC_VIEW = 'device.public.view';
    case DEVICE_PUBLIC_UPDATE = 'device.public.update';
    case DEVICE_VIDEO_VIEW = 'device.video.view';
    case DEVICE_VIDEO_UPDATE = 'device.video.update';
    case DEVICE_ACCESS_VIEW = 'device.access.view';
    case DEVICE_ACCESS_UPDATE = 'device.access.update';
    case DEVICE_CUPBOARD_VIEW = 'device.cupboard.view';
    case DEVICE_CUPBOARD_UPDATE = 'device.cupboard.update';
    case STORE_TAINI_NOTICE_VIEW = 'store.taini_notice.view';
    case STORE_TAINI_NOTICE_UPDATE = 'store.taini_notice.update';
    case DEVICE_K500_VIEW = 'device.k500.view';
    case DEVICE_K500_UPDATE = 'device.k500.update';
    case DEVICE_DEBUG_VIEW = 'device.debug.view';
    case DEVICE_DEBUG_MANAGE = 'device.debug.manage';
    case RESERVATION_VIEW = 'reservation.view';
    case RESERVATION_CANCEL = 'reservation.cancel';
    case RESERVATION_START = 'reservation.start';
    case RESERVATION_REFUND = 'reservation.refund';
    case RESERVATION_RESCHEDULE = 'reservation.reschedule';
    case RESERVATION_EXPORT = 'reservation.export';

    public function label(): string
    {
        return match ($this) {
            self::DASHBOARD_STATS_VIEW => 'Dashboard Stats View',
            self::STORE_VIEW => 'Store View',
            self::STORE_UPDATE => 'Store Update',
            self::ORDER_REFUND => 'Order Refund',
            self::MARKETING_CARD_VIEW => 'Marketing Card View',
            self::MARKETING_CARD_UPDATE => 'Marketing Card Update',
            self::MARKETING_RECHARGE_VIEW => 'Marketing Recharge View',
            self::MARKETING_RECHARGE_UPDATE => 'Marketing Recharge Update',
            self::PRICING_RULE_VIEW => 'Pricing Rule View',
            self::PRICING_RULE_UPDATE => 'Pricing Rule Update',
            self::MEMBER_VIEW => 'Member View',
            self::MEMBER_UPDATE => 'Member Update',
            self::CLEANING_TASK_VIEW => 'Cleaning Task View',
            self::CLEANING_TASK_ASSIGN => 'Cleaning Task Assign',
            self::COACH_VIEW => 'Coach View',
            self::COACH_UPDATE => 'Coach Update',
            self::COACH_ORDER_VIEW => 'Coach Order View',
            self::COACH_ORDER_UPDATE => 'Coach Order Update',
            self::VISITOR_VIEW => 'Visitor View',
            self::VISITOR_UPDATE => 'Visitor Update',
            self::ROOM_VIEW => 'Room View',
            self::ROOM_UPDATE => 'Room Update',
            self::DEVICE_PUBLIC_VIEW => 'Device Public View',
            self::DEVICE_PUBLIC_UPDATE => 'Device Public Update',
            self::DEVICE_VIDEO_VIEW => 'Device Video View',
            self::DEVICE_VIDEO_UPDATE => 'Device Video Update',
            self::DEVICE_ACCESS_VIEW => 'Device Access View',
            self::DEVICE_ACCESS_UPDATE => 'Device Access Update',
            self::DEVICE_CUPBOARD_VIEW => 'Device Cupboard View',
            self::DEVICE_CUPBOARD_UPDATE => 'Device Cupboard Update',
            self::STORE_TAINI_NOTICE_VIEW => 'Store Taini Notice View',
            self::STORE_TAINI_NOTICE_UPDATE => 'Store Taini Notice Update',
            self::DEVICE_K500_VIEW => 'Device K500 View',
            self::DEVICE_K500_UPDATE => 'Device K500 Update',
            self::DEVICE_DEBUG_VIEW => 'Device Debug View',
            self::DEVICE_DEBUG_MANAGE => 'Device Debug Manage',
            self::RESERVATION_VIEW => 'Reservation View',
            self::RESERVATION_CANCEL => 'Reservation Cancel',
            self::RESERVATION_START => 'Reservation Start',
            self::RESERVATION_REFUND => 'Reservation Refund',
            self::RESERVATION_RESCHEDULE => 'Reservation Reschedule',
            self::RESERVATION_EXPORT => 'Reservation Export',
        };
    }

    public function category(): string
    {
        return explode('.', $this->value)[0];
    }

    public function scope(): string
    {
        return str_ends_with($this->value, '.view') ? 'action:view' : 'action:operate';
    }
}
