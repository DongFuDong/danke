<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\Entities\DeviceConfig;

interface DeviceConfigRepositoryInterface
{
    public function upsert(DeviceConfig $config): DeviceConfig;

    /**
     * @return list<DeviceConfig>
     */
    public function findByDeviceId(int $deviceId): array;
}
