<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Enums;

enum PaymentStatus: string
{
    case CREATED = 'created';
    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case PAID = 'paid';
    case REFUNDING = 'refunding';
    case REFUNDED = 'refunded';
    case FAILED = 'failed';
    case CANCELLED = 'cancelled';
    case CLOSED = 'closed';

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::CREATED => in_array($target, [self::PENDING, self::FAILED, self::CANCELLED], true),
            self::PENDING => in_array($target, [self::PROCESSING, self::PAID, self::FAILED, self::CANCELLED, self::CLOSED], true),
            self::PROCESSING => in_array($target, [self::PAID, self::FAILED, self::CANCELLED], true),
            self::PAID => in_array($target, [self::REFUNDING, self::REFUNDED, self::CLOSED], true),
            self::REFUNDING => in_array($target, [self::REFUNDED, self::FAILED], true),
            self::REFUNDED, self::FAILED, self::CANCELLED, self::CLOSED => false,
        };
    }

    public function isFinal(): bool
    {
        return match ($this) {
            self::REFUNDED, self::FAILED, self::CANCELLED, self::CLOSED => true,
            default => false,
        };
    }
}
