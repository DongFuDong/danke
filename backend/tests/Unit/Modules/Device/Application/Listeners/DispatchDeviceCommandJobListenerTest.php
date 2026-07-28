<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Listeners;

use App\Modules\Device\Domain\Contracts\DeviceCommandLogRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceCommandRepositoryInterface;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;
use App\Modules\Device\Domain\Events\DeviceCommandRequested;
use App\Modules\Device\Domain\Gateways\DeviceGatewayInterface;
use App\Modules\Device\Infrastructure\Gateways\FakeDeviceGateway;
use App\Modules\Device\Infrastructure\Gateways\MqttDeviceGateway;
use App\Modules\Device\Infrastructure\Mqtt\FakeMqttClient;
use App\Shared\Queue\Jobs\SendDeviceCommandJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use Tests\Unit\Modules\Device\Application\Services\InMemoryDeviceCommandLogRepository;
use Tests\Unit\Modules\Device\Application\Services\InMemoryDeviceCommandRepository;

class DispatchDeviceCommandJobListenerTest extends TestCase
{
    public function test_device_command_requested_event_dispatches_send_device_command_job(): void
    {
        Queue::fake();

        $commandRepository = new InMemoryDeviceCommandRepository();
        $logRepository = new InMemoryDeviceCommandLogRepository();

        $this->app->instance(DeviceCommandRepositoryInterface::class, $commandRepository);
        $this->app->instance(DeviceCommandLogRepositoryInterface::class, $logRepository);
        $this->app->instance(DeviceGatewayInterface::class, new FakeDeviceGateway());
        $this->app->instance(MqttDeviceGateway::class, new MqttDeviceGateway(new FakeMqttClient()));

        event(new DeviceCommandRequested(
            commandNo: 'CMD-20260602-0001',
            commandType: 'OPEN_DOOR',
            requestSource: 'merchant_console',
            deviceId: 4001,
            gatewayId: 5001,
            roomId: 3003,
            orderId: 1003,
            orderNo: 'ORD-20260602-0003',
            payload: [
                'action' => 'open',
            ],
            context: [
                'operator' => 'merchant-1',
            ],
        ));

        $persisted = $commandRepository->findByCommandNo('CMD-20260602-0001');

        $this->assertNotNull($persisted);
        $this->assertSame(DeviceCommandStatus::PENDING, $persisted?->status);
        $this->assertCount(1, $logRepository->all());

        Queue::assertPushed(SendDeviceCommandJob::class, function (SendDeviceCommandJob $job): bool {
            $this->assertInstanceOf(ShouldQueue::class, $job);

            return $job->commandNo === 'CMD-20260602-0001'
                && $job->commandType === 'OPEN_DOOR'
                && $job->requestSource === 'merchant_console'
                && $job->deviceId === 4001
                && $job->gatewayId === 5001
                && $job->roomId === 3003
                && $job->orderId === 1003
                && $job->orderNo === 'ORD-20260602-0003'
                && $job->payload['action'] === 'open'
                && $job->context['operator'] === 'merchant-1';
        });
    }
}
