<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Entities;

use App\Modules\Device\Domain\Enums\DeviceAlertLevel;
use App\Modules\Device\Domain\Enums\DeviceAlertType;
use DateTimeImmutable;

final readonly class DeviceAlert
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public ?int $id,
        public DeviceAlertType $alertType,
        public DeviceAlertLevel $alertLevel,
        public ?int $deviceId = null,
        public ?string $commandNo = null,
        public ?string $receiptNo = null,
        public string $message = '',
        public array $context = [],
        public bool $escalated = false,
        public ?DateTimeImmutable $occurredAt = null,
    ) {
    }
}
