<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Events;

use DateTimeImmutable;

final readonly class DeviceAckReceived
{
    public function __construct(
        public ?int $deviceId,
        public ?string $commandNo,
        public string $receiptNo,
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
