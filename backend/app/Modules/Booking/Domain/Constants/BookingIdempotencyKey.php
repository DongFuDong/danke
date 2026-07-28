<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Constants;

final class BookingIdempotencyKey
{
    public const PAYMENT_CALLBACK = 'payment_callback';
    public const REFUND_CALLBACK = 'refund_callback';
    public const BOOKING_TRANSFER = 'booking_transfer';
    public const BOOKING_START_NOW = 'booking_start_now';
    public const BOOKING_RENEW_APPLY = 'booking_renew_apply';
    public const DEVICE_OPEN = 'device_open';
    public const DEVICE_EXTEND = 'device_extend';

    private function __construct()
    {
    }
}
