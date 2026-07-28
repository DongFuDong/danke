<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Events;

use DateTimeImmutable;

final readonly class BookingTransferFailed
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $reservationNo,
        public ?string $failureReason = null,
        public ?string $retryJob = null,
        public array $context = [],
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
