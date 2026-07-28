<?php

declare(strict_types=1);

namespace App\Modules\Order\Domain\Enums;

enum OrderStatus: string
{
    case CREATED = 'CREATED';
    case PENDING_PAYMENT = 'PENDING_PAYMENT';
    case PAID = 'PAID';
    case WAIT_USE = 'WAIT_USE';
    case IN_USE = 'IN_USE';
    case WAIT_FINAL_PAYMENT = 'WAIT_FINAL_PAYMENT';
    case COMPLETING = 'COMPLETING';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';
    case REFUNDING = 'REFUNDING';
    case REFUNDED = 'REFUNDED';
    case EXCEPTION = 'EXCEPTION';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases()
        );
    }
}
