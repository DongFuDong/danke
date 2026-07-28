<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Enums;

enum PaymentScene: string
{
    case BOOKING_CREATE = 'booking_create';
    case BOOKING_RENEW = 'booking_renew';
    case BOOKING_RESCHEDULE_DIFF = 'booking_reschedule_diff';
    case ORDER_CREATE = 'order_create';
    case RECHARGE = 'recharge';
    case BUY_CARD = 'buy_card';
    case ASSIST_PAY = 'assist_pay';
    case BOOKING_CANCEL_REFUND = 'booking_cancel_refund';

    public function isRefundScene(): bool
    {
        return match ($this) {
            self::BOOKING_CANCEL_REFUND => true,
            default => false,
        };
    }
}
