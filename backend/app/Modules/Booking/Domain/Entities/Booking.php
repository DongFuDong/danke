<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Entities;

use DateTimeImmutable;

final readonly class Booking
{
    /**
     * @param array<string, mixed>|null $priceSnapshot
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $reservationNo,
        public ?int $memberId,
        public ?int $storeId,
        public ?int $roomId,
        public string $status,
        public ?DateTimeImmutable $startAt = null,
        public ?DateTimeImmutable $endAt = null,
        public ?DateTimeImmutable $paidAt = null,
        public ?DateTimeImmutable $convertedAt = null,
        public ?array $priceSnapshot = null,
        public ?string $legacySourceTable = null,
        public ?int $legacySourceId = null,
        public ?array $meta = null,
    ) {
    }
}
