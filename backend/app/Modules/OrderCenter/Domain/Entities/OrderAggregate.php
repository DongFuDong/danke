<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class OrderAggregate
{
    /**
     * @param list<OrderItem> $items
     * @param list<OrderRenewal> $renewals
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $orderNo,
        public string $orderType,
        public string $status,
        public ?int $memberId = null,
        public ?int $merchantId = null,
        public ?int $storeId = null,
        public ?int $roomId = null,
        public ?OrderAmountSnapshot $amountSnapshot = null,
        public array $items = [],
        public array $renewals = [],
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $paidAt = null,
        public ?DateTimeImmutable $completedAt = null,
        public ?string $legacySourceTable = null,
        public ?int $legacySourceId = null,
        public ?array $meta = null,
        public ?string $bookingLockNo = null,
        public ?string $reservationNo = null,
        public ?string $sourceNo = null,
        public ?string $sourceChannel = null,
        public ?string $idempotencyKey = null,
    ) {
    }
}
