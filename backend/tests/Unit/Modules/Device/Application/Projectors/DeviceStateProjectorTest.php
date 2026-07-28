<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Projectors;

use App\Modules\Device\Application\Projectors\DeviceStateProjector;
use App\Modules\Device\Application\Services\DeviceLogService;
use App\Modules\Device\Domain\Enums\OnlineStatus;
use App\Modules\Device\Domain\Enums\StateConfidence;
use App\Modules\Device\Domain\Enums\SwitchStatus;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceLogRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceStateRepository;
use PHPUnit\Framework\TestCase;

class DeviceStateProjectorTest extends TestCase
{
    public function test_projector_is_idempotent_for_same_projection_key(): void
    {
        $stateRepository = new InMemoryDeviceStateRepository();
        $logRepository = new InMemoryDeviceLogRepository();
        $projector = new DeviceStateProjector(
            $stateRepository,
            new DeviceLogService($logRepository),
        );

        $payload = [
            'device_id' => 123,
            'source_type' => 'heartbeat',
            'heartbeat_id' => 'hb-123',
            'switch_status' => 'on',
        ];

        $first = $projector->project($payload);
        $second = $projector->project($payload);

        $state = $stateRepository->findByDeviceId(123);

        $this->assertSame('projected', $first['status']);
        $this->assertSame('duplicate', $second['status']);
        $this->assertNotNull($state);
        $this->assertSame(OnlineStatus::ONLINE, $state?->onlineStatus);
        $this->assertSame(SwitchStatus::ON, $state?->switchStatus);
        $this->assertSame(StateConfidence::HIGH, $state?->stateConfidence);
        $this->assertCount(1, $logRepository->all());
    }
}
