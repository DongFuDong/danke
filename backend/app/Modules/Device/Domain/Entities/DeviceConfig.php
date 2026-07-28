<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Entities;

use App\Modules\Device\Domain\Enums\DeviceStatus;

final readonly class DeviceConfig
{
    /**
     * @param array<string, mixed> $configValue
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public ?int $id,
        public int $deviceId,
        public string $configKey,
        public array $configValue = [],
        public DeviceStatus $status = DeviceStatus::ACTIVE,
        public array $metadata = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'device_id' => $this->deviceId,
            'config_key' => $this->configKey,
            'config_value' => $this->configValue,
            'status' => $this->status->value,
            'metadata' => $this->metadata,
        ];
    }
}
