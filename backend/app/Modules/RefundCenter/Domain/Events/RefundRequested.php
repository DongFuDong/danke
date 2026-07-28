<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Events;

use DateTimeImmutable;

final readonly class RefundRequested
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $refundNo,
        public string $businessOrderNo,
        public string $businessType,
        public string $requestedAmount,
        public array $context = [],
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
