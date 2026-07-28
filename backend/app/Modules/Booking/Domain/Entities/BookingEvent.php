<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Entities;

use DateTimeImmutable;

final readonly class BookingEvent
{
    /**
     * @param array<string, mixed>|null $payload
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $reservationNo,
        public string $eventName,
        public ?array $payload,
        public DateTimeImmutable $occurredAt,
        public ?DateTimeImmutable $publishedAt = null,
        public ?array $meta = null,
    ) {
    }
}
