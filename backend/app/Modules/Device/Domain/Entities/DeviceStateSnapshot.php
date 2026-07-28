<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Entities;

use DateTimeImmutable;

final readonly class DeviceStateSnapshot
{
    /**
     * @param array<string, mixed> $snapshot
     */
    public function __construct(
        public int $deviceId,
        public array $snapshot,
        public ?DateTimeImmutable $cachedAt = null,
    ) {
    }
}
