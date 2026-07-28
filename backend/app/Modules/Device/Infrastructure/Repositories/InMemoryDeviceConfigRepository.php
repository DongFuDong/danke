<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\DeviceConfigRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceConfig;

class InMemoryDeviceConfigRepository implements DeviceConfigRepositoryInterface
{
    /**
     * @var array<string, DeviceConfig>
     */
    private array $configs = [];

    private int $nextId = 1;

    public function upsert(DeviceConfig $config): DeviceConfig
    {
        $key = $config->deviceId . '|' . $config->configKey;
        $existing = $this->configs[$key] ?? null;

        $persisted = new DeviceConfig(
            id: $existing?->id ?? $config->id ?? $this->nextId++,
            deviceId: $config->deviceId,
            configKey: $config->configKey,
            configValue: $config->configValue,
            status: $config->status,
            metadata: $config->metadata,
        );

        $this->configs[$key] = $persisted;

        return $persisted;
    }

    public function findByDeviceId(int $deviceId): array
    {
        return array_values(array_filter(
            $this->configs,
            static fn (DeviceConfig $config): bool => $config->deviceId === $deviceId
        ));
    }
}
