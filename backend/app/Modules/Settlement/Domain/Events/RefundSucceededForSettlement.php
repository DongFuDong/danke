<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\Events;

use DateTimeImmutable;

final readonly class RefundSucceededForSettlement
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $refundNo,
        public ?string $orderNo = null,
        public ?int $refundId = null,
        public ?int $franchiseeId = null,
        public ?int $storeId = null,
        public string $refundAmount = '0.00',
        public array $context = [],
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
