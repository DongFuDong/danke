<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Events;

use DateTimeImmutable;

final readonly class RefundSucceeded
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $refundNo,
        public string $businessOrderNo,
        public string $businessType,
        public string $refundAmount,
        public ?string $channelRecordNo = null,
        public array $context = [],
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
