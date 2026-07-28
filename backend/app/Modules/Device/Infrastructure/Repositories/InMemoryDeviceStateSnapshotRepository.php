<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Contracts\DeviceStateSnapshotRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceStateSnapshot;

class InMemoryDeviceStateSnapshotRepository implements DeviceStateSnapshotRepositoryInterface
{
    /**
     * @var array<int, DeviceStateSnapshot>
     */
    private array $snapshots = [];

    public function put(DeviceStateSnapshot $snapshot): DeviceStateSnapshot
    {
        $this->snapshots[$snapshot->deviceId] = $snapshot;

        return $snapshot;
    }

    public function findByDeviceId(int $deviceId): ?DeviceStateSnapshot
    {
        return $this->snapshots[$deviceId] ?? null;
    }

    public function all(): array
    {
        return array_values($this->snapshots);
    }
}
