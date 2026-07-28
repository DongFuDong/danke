<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Events;

use DateTimeImmutable;

final readonly class DeviceCommandTimeout
{
    public function __construct(
        public string $commandNo,
        public ?int $deviceId,
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
