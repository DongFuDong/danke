<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Services;

use App\Modules\Device\Application\Projectors\DeviceOpsLogProjector;
use App\Modules\Device\Application\Services\DeviceLogService;
use App\Modules\Device\Application\Services\DeviceMonitorPortalService;
use App\Modules\Device\Domain\DTO\DeviceCommandRecordDto;
use App\Modules\Device\Domain\Enums\DeviceCommandStatus;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceLogRepository;
use PHPUnit\Framework\TestCase;

class DeviceOpsLogProjectorTest extends TestCase
{
    public function test_command_and_ack_and_connectivity_are_written_to_unified_logs(): void
    {
        $logRepository = new InMemoryDeviceLogRepository();
        $projector = new DeviceOpsLogProjector(new DeviceLogService($logRepository));

        $command = new DeviceCommandRecordDto(
            id: 10,
            commandNo: 'open_door:501:test-1',
            commandType: 'OPEN_DOOR',
            gatewayCode: 'k500',
            requestSource: 'scene.order_start',
            status: DeviceCommandStatus::SENT,
            deviceId: 501,
            storeId: 11,
            roomId: 21,
            orderId: 31,
            orderNo: 'ORD-001',
        );

        $projector->projectCommandAccepted($command);
        $projector->projectCommandDispatchResult($command, [
            'accepted_by_transport' => true,
            'transport_status' => 'queued',
        ]);
        $projector->projectAckReceived(501, $command->commandNo, 'ack-001');
        $projector->projectConnectivity(501, 'device.online', 'Device connectivity recovered.', 'heartbeat');

        $logs = $logRepository->all();

        $this->assertCount(4, $logs);
        $this->assertSame('command.accepted', $logs[0]->logType);
        $this->assertSame('command.dispatch_result', $logs[1]->logType);
        $this->assertSame('command.ack_received', $logs[2]->logType);
        $this->assertSame('device.online', $logs[3]->logType);
    }

    public function test_monitor_snapshot_can_link_to_logs(): void
    {
        $logRepository = new InMemoryDeviceLogRepository();
        $service = new DeviceMonitorPortalService(new DeviceLogService($logRepository));

        $service->captureSnapshot([
            'device_id' => 502,
            'store_id' => 12,
            'room_id' => 22,
            'alert_work_item_id' => 88,
        ]);

        $logs = $logRepository->all();

        $this->assertCount(1, $logs);
        $this->assertSame('snapshot.recorded', $logs[0]->logType);
        $this->assertSame(88, $logs[0]->alertWorkItemId);
    }
}
