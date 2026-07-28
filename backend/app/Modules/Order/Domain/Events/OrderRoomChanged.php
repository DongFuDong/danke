<?php

declare(strict_types=1);

namespace App\Modules\Order\Domain\Events;

use DateTimeImmutable;

final readonly class OrderRoomChanged
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $orderNo,
        public ?int $orderId = null,
        public ?int $storeId = null,
        public ?int $fromRoomId = null,
        public ?int $toRoomId = null,
        public array $context = [],
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
