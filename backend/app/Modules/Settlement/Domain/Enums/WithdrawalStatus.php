<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\Enums;

enum WithdrawalStatus: string
{
    case PENDING_REVIEW = 'pending_review';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case PAYING = 'paying';
    case PAID = 'paid';
    case PAYOUT_FAILED = 'payout_failed';
    case CANCELLED = 'cancelled';

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::PENDING_REVIEW => in_array($target, [self::APPROVED, self::REJECTED, self::CANCELLED], true),
            self::APPROVED => in_array($target, [self::PAYING, self::REJECTED], true),
            self::PAYING => in_array($target, [self::PAID, self::PAYOUT_FAILED], true),
            self::PAYOUT_FAILED => in_array($target, [self::PAYING, self::REJECTED], true),
            default => false,
        };
    }
}
