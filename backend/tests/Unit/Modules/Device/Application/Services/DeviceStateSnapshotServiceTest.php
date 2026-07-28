<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Services;

use App\Modules\Device\Application\Services\DeviceStateSnapshotService;
use App\Modules\Device\Domain\Entities\DeviceState;
use App\Modules\Device\Domain\Enums\HealthStatus;
use App\Modules\Device\Domain\Enums\OnlineStatus;
use App\Modules\Device\Domain\Enums\StateConfidence;
use App\Modules\Device\Domain\Enums\SwitchStatus;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceStateRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceStateSnapshotRepository;
use Tests\TestCase;

class DeviceStateSnapshotServiceTest extends TestCase
{
    public function test_refresh_writes_snapshot_into_cache_for_fast_follow_reads(): void
    {
        $stateRepository = new InMemoryDeviceStateRepository();
        $stateRepository->upsert(new DeviceState(
            deviceId: 901,
            onlineStatus: OnlineStatus::ONLINE,
            healthStatus: HealthStatus::UNKNOWN,
            switchStatus: SwitchStatus::ON,
            stateConfidence: StateConfidence::HIGH,
            sourceType: 'heartbeat',
        ));

        $service = new DeviceStateSnapshotService(
            $stateRepository,
            new InMemoryDeviceStateSnapshotRepository(),
            $this->app['cache'],
        );

        $service->refresh(901);

        $cachedOnlyService = new DeviceStateSnapshotService(
            new InMemoryDeviceStateRepository(),
            new InMemoryDeviceStateSnapshotRepository(),
            $this->app['cache'],
        );

        $snapshot = $cachedOnlyService->snapshotForDevice(901);

        $this->assertIsArray($snapshot);
        $this->assertSame(901, $snapshot['device_id']);
        $this->assertSame('online', $snapshot['online_status']);
    }
}
