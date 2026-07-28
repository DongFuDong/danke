<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Tasks;

use App\Modules\Device\Application\Services\DeviceAlertService;
use App\Modules\Device\Application\Services\DeviceCommandLogService;
use App\Modules\Device\Application\Services\DeviceCommandService;
use App\Modules\Device\Application\Services\OrderStartFailureCompensationService;
use App\Modules\Device\Application\Services\DeviceRetryPolicyService;
use App\Modules\Device\Application\Tasks\DeviceCommandRetryTask;
use App\Modules\Device\Application\Tasks\DeviceCommandTimeoutScanTask;
use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\Enums\DeviceAlertType;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceAlertRepository;
use App\Modules\Device\Infrastructure\Gateways\FakeDeviceGateway;
use App\Modules\Device\Infrastructure\Gateways\K500DeviceGateway;
use App\Modules\Device\Infrastructure\Gateways\MqttDeviceGateway;
use App\Modules\Device\Infrastructure\Mqtt\FakeMqttClient;
use App\Modules\Order\Application\Services\OrderApplicationService as OrderModuleApplicationService;
use DateTimeImmutable;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;
use Tests\Unit\Modules\Device\Application\Services\InMemoryDeviceCommandLogRepository;
use Tests\Unit\Modules\Device\Application\Services\InMemoryDeviceCommandRepository;

class DeviceCommandTimeoutAndRetryTaskTest extends TestCase
{
    public function test_timeout_command_enters_retrying_via_two_tasks(): void
    {
        Event::fake();

        $commandRepository = new InMemoryDeviceCommandRepository();
        $commandRepository->create(new DeviceCommandRecordDto(
            id: null,
            commandNo: 'OPEN_DOOR:601:timeout',
            commandType: 'OPEN_DOOR',
            gatewayCode: 'fake_device',
            requestSource: 'merchant.manual',
            status: DeviceCommandStatus::SENT,
            deviceId: 601,
            commandPayload: ['retry_count' => 0],
            createdAt: new DateTimeImmutable('-30 seconds'),
            updatedAt: new DateTimeImmutable('-30 seconds'),
        ));

        $logRepository = new InMemoryDeviceCommandLogRepository();
        $alertRepository = new InMemoryDeviceAlertRepository();
        $retryPolicy = new DeviceRetryPolicyService();
        $compensationService = new OrderStartFailureCompensationService(
            $this->createMock(OrderModuleApplicationService::class),
        );

        $timeoutTask = new DeviceCommandTimeoutScanTask(
            $commandRepository,
            new DeviceCommandLogService($logRepository),
            new DeviceAlertService($alertRepository),
            $retryPolicy,
            $compensationService,
        );
        $retryTask = new DeviceCommandRetryTask(
            $commandRepository,
            new DeviceCommandLogService($logRepository),
            $retryPolicy,
            new DeviceCommandService(
                $commandRepository,
                $logRepository,
                new FakeDeviceGateway(),
                new MqttDeviceGateway(new FakeMqttClient()),
                new K500DeviceGateway(),
                new FakeDeviceGateway(),
                $compensationService,
            ),
        );

        $timedOut = $timeoutTask->run(new DateTimeImmutable('now'));
        $retried = $retryTask->run();
        $updated = $commandRepository->findByCommandNo('OPEN_DOOR:601:timeout');

        $this->assertSame(['OPEN_DOOR:601:timeout'], $timedOut);
        $this->assertSame(['OPEN_DOOR:601:timeout'], $retried);
        $this->assertNotNull($updated);
        $this->assertSame(DeviceCommandStatus::SENT, $updated?->status);
        $this->assertSame(1, (int) ($updated?->commandPayload['retry_count'] ?? 0));
        $this->assertCount(1, $alertRepository->all());
        $this->assertSame(DeviceAlertType::COMMAND_TIMEOUT, $alertRepository->all()[0]->alertType);
    }
}
