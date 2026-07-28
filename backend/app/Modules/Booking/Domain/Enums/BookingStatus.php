<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Enums;

enum BookingStatus: string
{
    case CREATED = 'CREATED';
    case PENDING_PAYMENT = 'PENDING_PAYMENT';
    case PAID = 'PAID';
    case WAIT_USE = 'WAIT_USE';
    case IN_USE = 'IN_USE';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';
    case EXPIRED = 'EXPIRED';
    case REFUNDING = 'REFUNDING';
    case REFUNDED = 'REFUNDED';
    case EXCEPTION = 'EXCEPTION';
}
