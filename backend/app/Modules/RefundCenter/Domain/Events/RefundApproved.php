<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Events;

use DateTimeImmutable;

final readonly class RefundApproved
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $refundNo,
        public string $approvedAmount,
        public array $context = [],
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
