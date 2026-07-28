<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Events;

use DateTimeImmutable;

final readonly class DeviceOffline
{
    public function __construct(
        public int $deviceId,
        public ?string $sourceType = null,
        public ?DateTimeImmutable $occurredAt = new DateTimeImmutable(),
    ) {
    }
}
