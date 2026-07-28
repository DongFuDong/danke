<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Tasks;

use App\Modules\Device\Application\Projectors\DeviceStateProjector;
use App\Modules\Device\Application\Services\DeviceAlertService;
use App\Modules\Device\Application\Services\DeviceLogService;
use App\Modules\Device\Application\Tasks\DeviceOfflineRefreshTask;
use App\Modules\Device\Domain\Entities\DeviceState;
use App\Modules\Device\Domain\Enums\HealthStatus;
use App\Modules\Device\Domain\Enums\OnlineStatus;
use App\Modules\Device\Domain\Enums\StateConfidence;
use App\Modules\Device\Domain\Enums\SwitchStatus;
use App\Modules\Device\Domain\Events\DeviceOnline;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceAlertRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceLogRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceStateRepository;
use DateTimeImmutable;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class DeviceOfflineRefreshTaskTest extends TestCase
{
    public function test_offline_device_recovers_and_dispatches_device_online(): void
    {
        Event::fake();

        $stateRepository = new InMemoryDeviceStateRepository();
        $stateRepository->upsert(new DeviceState(
            deviceId: 701,
            onlineStatus: OnlineStatus::OFFLINE,
            healthStatus: HealthStatus::UNKNOWN,
            switchStatus: SwitchStatus::OFF,
            stateConfidence: StateConfidence::LOW,
            sourceType: 'offline_refresh',
            lastSeenAt: new DateTimeImmutable('-20 minutes'),
            offlineSinceAt: new DateTimeImmutable('-20 minutes'),
            reportedAt: new DateTimeImmutable('-20 minutes'),
        ));

        $projector = new DeviceStateProjector(
            $stateRepository,
            new DeviceLogService(new InMemoryDeviceLogRepository()),
        );

        $task = new DeviceOfflineRefreshTask(
            $stateRepository,
            $projector,
            new DeviceAlertService(new InMemoryDeviceAlertRepository()),
        );

        $task->run(new DateTimeImmutable('now'), 120, 600);
        $projector->project([
            'device_id' => 701,
            'source_type' => 'heartbeat',
            'heartbeat_id' => 'hb-701-recover',
            'switch_status' => 'on',
        ]);

        Event::assertDispatched(DeviceOnline::class, function (DeviceOnline $event): bool {
            return $event->deviceId === 701 && $event->sourceType === 'heartbeat';
        });
    }
}
