<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Entities;

use DateTimeImmutable;

final readonly class BookingStateLog
{
    /**
     * @param array<string, mixed>|null $context
     */
    public function __construct(
        public ?int $id,
        public string $reservationNo,
        public string $fromStatus,
        public string $toStatus,
        public string $event,
        public ?string $operatorType,
        public ?string $operatorId,
        public ?array $context,
        public DateTimeImmutable $occurredAt,
    ) {
    }
}
