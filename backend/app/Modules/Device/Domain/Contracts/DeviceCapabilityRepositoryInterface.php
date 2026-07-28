<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\Entities\DeviceCapability;

interface DeviceCapabilityRepositoryInterface
{
    /**
     * @param list<DeviceCapability> $capabilities
     * @return list<DeviceCapability>
     */
    public function replaceForDevice(int $deviceId, array $capabilities): array;

    /**
     * @return list<DeviceCapability>
     */
    public function findByDeviceId(int $deviceId): array;
}
