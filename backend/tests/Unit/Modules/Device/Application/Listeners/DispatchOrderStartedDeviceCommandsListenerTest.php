<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Listeners;

use App\Modules\Device\Domain\Contracts\DeviceCommandLogRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceCommandRepositoryInterface;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;
use App\Modules\Device\Domain\Gateways\DeviceGatewayInterface;
use App\Modules\Device\Infrastructure\Gateways\FakeDeviceGateway;
use App\Modules\Device\Infrastructure\Gateways\MqttDeviceGateway;
use App\Modules\Device\Infrastructure\Mqtt\FakeMqttClient;
use App\Modules\Order\Domain\Events\OrderStarted;
use App\Shared\Queue\Jobs\SendDeviceCommandJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use Tests\Unit\Modules\Device\Application\Services\InMemoryDeviceCommandLogRepository;
use Tests\Unit\Modules\Device\Application\Services\InMemoryDeviceCommandRepository;

class DispatchOrderStartedDeviceCommandsListenerTest extends TestCase
{
    public function test_order_started_event_dispatches_device_command_job(): void
    {
        Queue::fake();

        $commandRepository = new InMemoryDeviceCommandRepository();
        $logRepository = new InMemoryDeviceCommandLogRepository();

        $this->app->instance(DeviceCommandRepositoryInterface::class, $commandRepository);
        $this->app->instance(DeviceCommandLogRepositoryInterface::class, $logRepository);
        $this->app->instance(DeviceGatewayInterface::class, new FakeDeviceGateway());
        $this->app->instance(MqttDeviceGateway::class, new MqttDeviceGateway(new FakeMqttClient()));

        event(new OrderStarted(
            orderNo: 'ORD-20260602-0002',
            orderId: 1002,
            storeId: 2002,
            roomId: 3002,
            context: [
                'source_scene' => 'scan_start',
            ],
        ));

        $persisted = $commandRepository->findByCommandNo('order-start:ORD-20260602-0002');

        $this->assertNotNull($persisted);
        $this->assertSame(DeviceCommandStatus::PENDING, $persisted?->status);
        $this->assertCount(1, $logRepository->all());

        Queue::assertPushed(SendDeviceCommandJob::class, function (SendDeviceCommandJob $job): bool {
            $this->assertInstanceOf(ShouldQueue::class, $job);

            return $job->commandNo === 'order-start:ORD-20260602-0002'
                && $job->commandType === 'OPEN_DOOR'
                && $job->requestSource === OrderStarted::class
                && $job->roomId === 3002
                && $job->orderId === 1002
                && $job->orderNo === 'ORD-20260602-0002'
                && $job->payload['scene_code'] === 'START_ROOM_SCENE'
                && $job->context['source_scene'] === 'scan_start';
        });
    }
}
