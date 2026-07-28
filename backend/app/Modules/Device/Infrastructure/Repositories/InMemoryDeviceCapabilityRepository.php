<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\DeviceCapabilityRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceCapability;

class InMemoryDeviceCapabilityRepository implements DeviceCapabilityRepositoryInterface
{
    /**
     * @var array<int, DeviceCapability>
     */
    private array $capabilities = [];

    private int $nextId = 1;

    public function replaceForDevice(int $deviceId, array $capabilities): array
    {
        $this->capabilities = array_filter(
            $this->capabilities,
            static fn (DeviceCapability $capability): bool => $capability->deviceId !== $deviceId
        );

        $persisted = [];
        foreach ($capabilities as $capability) {
            $persisted[] = new DeviceCapability(
                id: $capability->id ?? $this->nextId++,
                deviceId: $deviceId,
                capabilityCode: $capability->capabilityCode,
                readable: $capability->readable,
                writable: $capability->writable,
                executable: $capability->executable,
                metadata: $capability->metadata,
            );
        }

        foreach ($persisted as $capability) {
            $this->capabilities[$capability->id ?? 0] = $capability;
        }

        return $persisted;
    }

    public function findByDeviceId(int $deviceId): array
    {
        return array_values(array_filter(
            $this->capabilities,
            static fn (DeviceCapability $capability): bool => $capability->deviceId === $deviceId
        ));
    }
}
