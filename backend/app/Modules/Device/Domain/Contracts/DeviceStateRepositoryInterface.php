<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\Entities\DeviceState;

interface DeviceStateRepositoryInterface
{
    public function upsert(DeviceState $state): DeviceState;

    public function findByDeviceId(int $deviceId): ?DeviceState;

    /**
     * @return list<DeviceState>
     */
    public function all(): array;
}
