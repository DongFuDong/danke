<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Services;

use App\Modules\Device\Application\Services\DeviceCommandService;
use App\Modules\Device\Application\Services\OrderStartFailureCompensationService;
use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\DTO\DeviceCommandRequestDto;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;
use App\Modules\Device\Infrastructure\Gateways\FakeDeviceGateway;
use App\Modules\Device\Infrastructure\Gateways\K500DeviceGateway;
use App\Modules\Device\Infrastructure\Gateways\MqttDeviceGateway;
use App\Modules\Device\Infrastructure\Mqtt\FakeMqttClient;
use App\Modules\Order\Application\Services\OrderApplicationService as OrderModuleApplicationService;
use App\Modules\Order\Domain\Events\OrderStarted;
use App\Shared\Queue\Jobs\SendDeviceCommandJob;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DeviceCommandServiceTest extends TestCase
{
    public function test_request_order_start_devices_persists_command_before_queue_dispatch(): void
    {
        Queue::fake();

        $commandRepository = new InMemoryDeviceCommandRepository();
        $logRepository = new InMemoryDeviceCommandLogRepository();

        $service = new DeviceCommandService(
            $commandRepository,
            $logRepository,
            new FakeDeviceGateway(),
            new MqttDeviceGateway(new FakeMqttClient()),
            new K500DeviceGateway(),
            new FakeDeviceGateway(),
            new OrderStartFailureCompensationService(
                $this->createMock(OrderModuleApplicationService::class),
            ),
        );

        $command = $service->requestOrderStartDevices(new OrderStarted(
            orderNo: 'ORD-DEVICE-1001',
            orderId: 1101,
            storeId: 2101,
            roomId: 3101,
            context: [
                'source_scene' => 'scan_start',
            ],
        ));

        $persisted = $commandRepository->findByCommandNo('order-start:ORD-DEVICE-1001');

        $this->assertSame(DeviceCommandStatus::PENDING, $command->status);
        $this->assertNotNull($persisted);
        $this->assertSame(DeviceCommandStatus::PENDING, $persisted?->status);
        $this->assertCount(1, $logRepository->all());
        $this->assertSame('command_created', $logRepository->all()[0]->logType);

        Queue::assertPushed(SendDeviceCommandJob::class, function (SendDeviceCommandJob $job): bool {
            return $job->commandNo === 'order-start:ORD-DEVICE-1001'
                && $job->commandType === 'OPEN_DOOR'
                && $job->orderNo === 'ORD-DEVICE-1001';
        });
    }

    public function test_dispatch_persisted_command_records_failure_reason_when_gateway_fails(): void
    {
        $commandRepository = new InMemoryDeviceCommandRepository();
        $logRepository = new InMemoryDeviceCommandLogRepository();

        $created = $commandRepository->create(new DeviceCommandRecordDto(
            id: null,
            commandNo: 'CMD-FAIL-1001',
            commandType: 'OPEN_DOOR',
            gatewayCode: 'fake_device',
            requestSource: 'device_test',
            status: DeviceCommandStatus::PENDING,
            orderNo: 'ORD-FAIL-1001',
        ));

        $service = new DeviceCommandService(
            $commandRepository,
            $logRepository,
            new FakeDeviceGateway(true, 'Gateway send failed.'),
            new MqttDeviceGateway(new FakeMqttClient()),
            new K500DeviceGateway(),
            new FakeDeviceGateway(true, 'Gateway send failed.'),
            new OrderStartFailureCompensationService(
                $this->createMock(OrderModuleApplicationService::class),
            ),
        );

        $service->dispatchPersistedCommand($created->commandNo);

        $updated = $commandRepository->findByCommandNo($created->commandNo);

        $this->assertNotNull($updated);
        $this->assertSame(DeviceCommandStatus::FAILED, $updated?->status);
        $this->assertSame('Gateway send failed.', $updated?->failureReason);
        $this->assertCount(2, $logRepository->all());
        $this->assertSame('command_dispatching', $logRepository->all()[0]->logType);
        $this->assertSame('command_failed', $logRepository->all()[1]->logType);
        $this->assertSame(DeviceCommandStatus::FAILED->value, $logRepository->all()[1]->toStatus);
    }

    public function test_dispatch_persisted_command_marks_command_as_sent_on_success(): void
    {
        $commandRepository = new InMemoryDeviceCommandRepository();
        $logRepository = new InMemoryDeviceCommandLogRepository();

        $created = $commandRepository->create(new DeviceCommandRecordDto(
            id: null,
            commandNo: 'CMD-SUCCESS-1001',
            commandType: 'DEVICE_ON',
            gatewayCode: 'fake_device',
            requestSource: 'device_test',
            status: DeviceCommandStatus::PENDING,
            orderNo: 'ORD-SUCCESS-1001',
        ));

        $service = new DeviceCommandService(
            $commandRepository,
            $logRepository,
            new FakeDeviceGateway(),
            new MqttDeviceGateway(new FakeMqttClient()),
            new K500DeviceGateway(),
            new FakeDeviceGateway(),
            new OrderStartFailureCompensationService(
                $this->createMock(OrderModuleApplicationService::class),
            ),
        );

        $service->dispatchPersistedCommand($created->commandNo);

        $updated = $commandRepository->findByCommandNo($created->commandNo);

        $this->assertNotNull($updated);
        $this->assertSame(DeviceCommandStatus::SENT, $updated?->status);
        $this->assertNull($updated?->failureReason);
        $this->assertCount(2, $logRepository->all());
        $this->assertSame('command_dispatching', $logRepository->all()[0]->logType);
        $this->assertSame('command_sent', $logRepository->all()[1]->logType);
    }
}
