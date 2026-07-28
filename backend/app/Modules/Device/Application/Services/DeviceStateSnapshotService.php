<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Domain\Contracts\DeviceStateRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceStateSnapshotRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceStateSnapshot;
use DateTimeImmutable;
use Illuminate\Contracts\Cache\Factory as CacheFactory;

class DeviceStateSnapshotService
{
    public function __construct(
        private readonly DeviceStateRepositoryInterface $stateRepository,
        private readonly DeviceStateSnapshotRepositoryInterface $snapshotRepository,
        private readonly ?CacheFactory $cacheFactory = null,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function snapshotForDevice(int $deviceId): ?array
    {
        $cacheKey = $this->cacheKey($deviceId);
        $cached = $this->cacheFactory?->store()->get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $snapshot = $this->snapshotRepository->findByDeviceId($deviceId);
        if ($snapshot !== null) {
            $this->cacheFactory?->store()->put($cacheKey, $snapshot->snapshot, now()->addMinutes(10));
        }

        return $snapshot?->snapshot;
    }

    public function refresh(int $deviceId): ?DeviceStateSnapshot
    {
        $state = $this->stateRepository->findByDeviceId($deviceId);
        if ($state === null) {
            return null;
        }

        $snapshot = $this->snapshotRepository->put(new DeviceStateSnapshot(
            deviceId: $deviceId,
            snapshot: $state->toArray(),
            cachedAt: new DateTimeImmutable('now'),
        ));

        $this->cacheFactory?->store()->put(
            $this->cacheKey($deviceId),
            $snapshot->snapshot,
            now()->addMinutes(10),
        );

        return $snapshot;
    }

    private function cacheKey(int $deviceId): string
    {
        return 'device_state_snapshot:' . $deviceId;
    }
}
