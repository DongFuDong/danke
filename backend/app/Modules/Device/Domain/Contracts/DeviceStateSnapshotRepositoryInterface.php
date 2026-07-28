<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\Entities\DeviceStateSnapshot;

interface DeviceStateSnapshotRepositoryInterface
{
    public function put(DeviceStateSnapshot $snapshot): DeviceStateSnapshot;

    public function findByDeviceId(int $deviceId): ?DeviceStateSnapshot;

    /**
     * @return list<DeviceStateSnapshot>
     */
    public function all(): array;
}
