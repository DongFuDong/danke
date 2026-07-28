<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Models\DeviceStateSnapshot as DeviceStateSnapshotModel;
use App\Modules\Device\Domain\Contracts\DeviceStateSnapshotRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceStateSnapshot;

class EloquentDeviceStateSnapshotRepository implements DeviceStateSnapshotRepositoryInterface
{
    public function put(DeviceStateSnapshot $snapshot): DeviceStateSnapshot
    {
        $model = DeviceStateSnapshotModel::query()->updateOrCreate(
            ['device_id' => $snapshot->deviceId],
            [
                'snapshot_json' => $snapshot->snapshot,
                'cached_at' => $snapshot->cachedAt,
            ],
        );

        return $this->toEntity($model);
    }

    public function findByDeviceId(int $deviceId): ?DeviceStateSnapshot
    {
        $model = DeviceStateSnapshotModel::query()
            ->where('device_id', $deviceId)
            ->first();

        return $model?->exists ? $this->toEntity($model) : null;
    }

    public function all(): array
    {
        return array_map(
            fn (DeviceStateSnapshotModel $model): DeviceStateSnapshot => $this->toEntity($model),
            DeviceStateSnapshotModel::query()->orderBy('id')->get()->all(),
        );
    }

    private function toEntity(DeviceStateSnapshotModel $model): DeviceStateSnapshot
    {
        return new DeviceStateSnapshot(
            deviceId: (int) $model->getAttribute('device_id'),
            snapshot: $model->getAttribute('snapshot_json') ?? [],
            cachedAt: $model->getAttribute('cached_at')?->toDateTimeImmutable(),
        );
    }
}
