<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\Events;

use DateTimeImmutable;

final readonly class OrderCompletedForSettlement
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $orderNo,
        public ?int $orderId = null,
        public ?int $franchiseeId = null,
        public ?int $agentFranchiseeId = null,
        public ?int $storeId = null,
        public string $grossAmount = '0.00',
        public array $context = [],
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
