<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Services;

use App\Modules\Device\Application\Parsers\K500MessageParser;
use App\Modules\Device\Application\Projectors\DeviceStateProjector;
use App\Modules\Device\Application\Services\CommandCorrelationService;
use App\Modules\Device\Application\Services\DeviceAckHandler;
use App\Modules\Device\Application\Services\DeviceAckIngress;
use App\Modules\Device\Application\Services\DeviceAlertService;
use App\Modules\Device\Application\Services\DeviceCommandLogService;
use App\Modules\Device\Application\Services\DeviceLogService;
use App\Modules\Device\Application\Services\OrderStartFailureCompensationService;
use App\Modules\Device\Application\Services\ReceiptDedupService;
use App\Modules\Device\Application\Support\DeviceMessageParserRegistry;
use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\Entities\CommandCorrelation;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;
use App\Modules\Device\Domain\Enums\DeviceAlertType;
use App\Modules\Device\Infrastructure\Repositories\InMemoryCommandCorrelationRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceAlertRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceLogRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceReceiptRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceStateRepository;
use App\Modules\Order\Application\Services\OrderApplicationService as OrderModuleApplicationService;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;
use Tests\Unit\Shared\Support\Lock\InMemoryLockStore;

class DeviceAckIngressTest extends TestCase
{
    public function test_duplicate_receipt_is_deduplicated(): void
    {
        Event::fake();

        [$ingress, $receiptRepository] = $this->makeIngress();

        $payload = [
            'device_id' => 101,
            'receipt_no' => 'ack-1001',
            'msg_id' => 'msg-1001',
            'command_no' => 'OPEN_DOOR:101:manual-1001',
            'switch_status' => 'on',
            'online_status' => 'online',
        ];

        $first = $ingress->ingest('k500', $payload);
        $second = $ingress->ingest('k500', $payload);

        $this->assertSame('handled', $first['status']);
        $this->assertSame('duplicate', $second['status']);
        $this->assertCount(1, $receiptRepository->all());
    }

    public function test_duplicate_heartbeat_is_deduplicated_by_projection_key(): void
    {
        Event::fake();

        [$ingress, , , , $stateRepository] = $this->makeIngress();

        $payload = [
            'device_id' => 202,
            'source_type' => 'heartbeat',
            'receipt_no' => 'hb-2001',
            'msg_id' => 'hb-2001',
            'switch_status' => 'off',
        ];

        $first = $ingress->ingest('k500', $payload);
        $second = $ingress->ingest('k500', $payload);
        $state = $stateRepository->findByDeviceId(202);

        $this->assertSame('projected', $first['projection']['status']);
        $this->assertSame('duplicate', $second['status']);
        $this->assertNotNull($state);
        $this->assertSame('online', $state?->onlineStatus->value);
        $this->assertSame('off', $state?->switchStatus->value);
    }

    public function test_unmatched_receipt_raises_alert(): void
    {
        Event::fake();

        [$ingress, , , $alertRepository] = $this->makeIngress();

        $result = $ingress->ingest('k500', [
            'device_id' => 303,
            'receipt_no' => 'ack-unmatched',
            'msg_id' => 'msg-unmatched',
            'online_status' => 'online',
        ]);

        $this->assertSame('handled', $result['status']);
        $this->assertCount(1, $alertRepository->all());
        $this->assertSame(DeviceAlertType::RECEIPT_UNMATCHED, $alertRepository->all()[0]->alertType);
    }

    public function test_matched_receipt_marks_command_as_acked(): void
    {
        Event::fake();

        [$ingress, , , , , $commandRepository] = $this->makeIngress();

        $result = $ingress->ingest('k500', [
            'device_id' => 101,
            'receipt_no' => 'ack-1001',
            'msg_id' => 'msg-1001',
            'command_no' => 'OPEN_DOOR:101:manual-1001',
            'result' => 'success',
            'online_status' => 'online',
        ]);

        $updated = $commandRepository->findByCommandNo('OPEN_DOOR:101:manual-1001');

        $this->assertSame('handled', $result['status']);
        $this->assertNotNull($updated);
        $this->assertSame(DeviceCommandStatus::ACKED, $updated?->status);
    }

    /**
     * @return array{
     *   0: DeviceAckIngress,
     *   1: InMemoryDeviceReceiptRepository,
     *   2: InMemoryCommandCorrelationRepository,
     *   3: InMemoryDeviceAlertRepository,
     *   4: InMemoryDeviceStateRepository,
     *   5: InMemoryDeviceCommandRepository
     * }
     */
    private function makeIngress(): array
    {
        $receiptRepository = new InMemoryDeviceReceiptRepository();
        $correlationRepository = new InMemoryCommandCorrelationRepository();
        $alertRepository = new InMemoryDeviceAlertRepository();
        $stateRepository = new InMemoryDeviceStateRepository();
        $deviceLogRepository = new InMemoryDeviceLogRepository();
        $commandRepository = new InMemoryDeviceCommandRepository();

        $commandRepository->create(new DeviceCommandRecordDto(
            id: null,
            commandNo: 'OPEN_DOOR:101:manual-1001',
            commandType: 'OPEN_DOOR',
            gatewayCode: 'k500',
            requestSource: 'merchant.manual',
            status: DeviceCommandStatus::SENT,
            deviceId: 101,
        ));

        $correlationRepository->save(new CommandCorrelation(
            id: null,
            commandNo: 'OPEN_DOOR:101:manual-1001',
            deviceId: 101,
            messageId: 'msg-1001',
            serial: 'SN-101',
            vendorRequestNo: 'vendor-1001',
            deviceSn: 'SN-101',
        ));

        $ackHandler = new DeviceAckHandler(
            new ReceiptDedupService($receiptRepository, new InMemoryLockStore()),
            new CommandCorrelationService(
                $correlationRepository,
                $commandRepository,
            ),
            $commandRepository,
            new DeviceCommandLogService(new InMemoryDeviceCommandLogRepository()),
            new DeviceStateProjector(
                $stateRepository,
                new DeviceLogService($deviceLogRepository),
            ),
            new DeviceAlertService($alertRepository),
            new OrderStartFailureCompensationService(
                $this->createMock(OrderModuleApplicationService::class),
            ),
        );

        $ingress = new DeviceAckIngress(
            new DeviceMessageParserRegistry([
                new K500MessageParser(),
            ]),
            $ackHandler,
        );

        return [$ingress, $receiptRepository, $correlationRepository, $alertRepository, $stateRepository, $commandRepository];
    }
}
