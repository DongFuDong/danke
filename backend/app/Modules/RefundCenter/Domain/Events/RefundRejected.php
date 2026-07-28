<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Events;

use DateTimeImmutable;

final readonly class RefundRejected
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $refundNo,
        public string $reason,
        public array $context = [],
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
