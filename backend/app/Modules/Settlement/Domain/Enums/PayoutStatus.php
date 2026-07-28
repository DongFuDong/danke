<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\Enums;

enum PayoutStatus: string
{
    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';
    case NEEDS_RETRY = 'needs_retry';

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::PENDING => in_array($target, [self::PROCESSING, self::FAILED], true),
            self::PROCESSING => in_array($target, [self::SUCCEEDED, self::FAILED, self::NEEDS_RETRY], true),
            self::FAILED, self::NEEDS_RETRY => in_array($target, [self::PROCESSING], true),
            default => false,
        };
    }
}
