<?php

declare(strict_types=1);

namespace App\Modules\Order\Domain\Events;

use DateTimeImmutable;

final readonly class OrderRenewed
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $orderNo,
        public ?int $orderId = null,
        public ?int $storeId = null,
        public ?int $roomId = null,
        public ?int $renewMinutes = null,
        public array $context = [],
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
