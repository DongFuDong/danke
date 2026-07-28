<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Entities;

use DateTimeImmutable;

final readonly class CommandCorrelation
{
    public function __construct(
        public ?int $id,
        public string $commandNo,
        public ?int $deviceId = null,
        public ?string $messageId = null,
        public ?string $serial = null,
        public ?string $vendorRequestNo = null,
        public ?string $deviceSn = null,
        public ?DateTimeImmutable $recordedAt = null,
    ) {
    }
}
