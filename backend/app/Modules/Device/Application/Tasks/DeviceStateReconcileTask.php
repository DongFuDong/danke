<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Tasks;

use App\Modules\Device\Application\Services\DeviceStateSnapshotService;
use App\Modules\Device\Domain\Contracts\DeviceStateRepositoryInterface;

class DeviceStateReconcileTask
{
    public function __construct(
        private readonly DeviceStateRepositoryInterface $stateRepository,
        private readonly DeviceStateSnapshotService $snapshotService,
    ) {
    }

    /**
     * @return list<int>
     */
    public function run(): array
    {
        $deviceIds = [];

        foreach ($this->stateRepository->all() as $state) {
            $this->snapshotService->refresh($state->deviceId);
            $deviceIds[] = $state->deviceId;
        }

        return $deviceIds;
    }
}
