<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Events;

use DateTimeImmutable;

final readonly class BookingCreated
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $reservationNo,
        public ?int $bookingId = null,
        public ?string $paymentGroupNo = null,
        public array $context = [],
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
