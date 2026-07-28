<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Entities;

use DateTimeImmutable;

final readonly class BookingLock
{
    /**
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $lockNo,
        public string $lockKey,
        public ?string $reservationNo,
        public ?string $sourceNo,
        public ?string $promotedOrderNo,
        public ?int $storeId,
        public ?int $roomId,
        public string $status,
        public string $lockType,
        public ?string $activeToken,
        public ?string $idempotencyKey,
        public DateTimeImmutable $blockStartAt,
        public DateTimeImmutable $blockEndAt,
        public ?DateTimeImmutable $holdExpiresAt = null,
        public ?DateTimeImmutable $confirmedAt = null,
        public ?DateTimeImmutable $releasedAt = null,
        public int $cleaningBufferMinutes = 30,
        public string $source = 'booking',
        public ?array $meta = null,
    ) {
    }
}
