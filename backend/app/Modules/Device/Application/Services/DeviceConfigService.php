<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Domain\Contracts\DeviceConfigRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceConfig;
use App\Modules\Device\Domain\Enums\DeviceStatus;

class DeviceConfigService
{
    public function __construct(
        private readonly DeviceConfigRepositoryInterface $deviceConfigRepository,
    ) {
    }

    /**
     * @param array<string, mixed> $configMap
     * @return array<string, mixed>
     */
    public function upsertConfigs(int $deviceId, array $configMap): array
    {
        $configs = [];

        foreach ($configMap as $configKey => $configValue) {
            $configs[] = $this->deviceConfigRepository->upsert(new DeviceConfig(
                id: null,
                deviceId: $deviceId,
                configKey: (string) $configKey,
                configValue: is_array($configValue) ? $configValue : ['value' => $configValue],
                status: DeviceStatus::ACTIVE,
            ));
        }

        return [
            'module' => 'Device',
            'surface' => 'device_config_write',
            'status' => 'accepted',
            'configs' => array_map(
                static fn (DeviceConfig $config): array => $config->toArray(),
                $configs
            ),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listByDeviceId(int $deviceId): array
    {
        return array_map(
            static fn (DeviceConfig $config): array => $config->toArray(),
            $this->deviceConfigRepository->findByDeviceId($deviceId)
        );
    }
}
