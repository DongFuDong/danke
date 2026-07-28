<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Events;

use DateTimeImmutable;

final readonly class DeviceCommandFailed
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $commandNo,
        public ?string $orderNo = null,
        public ?string $reservationNo = null,
        public ?string $failureReason = null,
        public array $context = [],
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
