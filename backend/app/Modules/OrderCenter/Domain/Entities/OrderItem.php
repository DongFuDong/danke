<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class OrderItem
{
    /**
     * @param array<string, mixed>|null $meta
     * @param array<string, mixed>|null $priceSnapshot
     */
    public function __construct(
        public ?int $id,
        public string $orderNo,
        public string $itemType,
        public ?int $resourceId,
        public string $resourceName,
        public int $quantity = 1,
        public int|float $unitPrice = 0,
        public int|float $lineAmount = 0,
        public ?array $meta = null,
        public ?int $roomId = null,
        public ?DateTimeImmutable $startAt = null,
        public ?DateTimeImmutable $endAt = null,
        public ?string $sourceChannel = null,
        public ?array $priceSnapshot = null,
    ) {
    }
}
