<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Services;

use App\Modules\Device\Application\Services\DeviceLogService;
use App\Modules\Device\Application\Services\DeviceOpsService;
use App\Modules\Device\Application\Services\DeviceReconciliationService;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceLogRepository;
use PHPUnit\Framework\TestCase;

class DeviceReconciliationServiceTest extends TestCase
{
    public function test_reconciliation_finds_unexecuted_unsynced_and_stale_alert_items(): void
    {
        $opsService = new DeviceOpsService(new DeviceLogService(new InMemoryDeviceLogRepository()));
        $service = new DeviceReconciliationService($opsService);
        $service->seedTestingData(
            commands: [[
                'device_id' => 801,
                'command_no' => 'cmd-801',
                'status' => 'SENT',
            ]],
            snapshots: [[
                'device_id' => 802,
                'last_receipt_no' => 'ack-802',
                'last_command_no' => 'cmd-802',
                'state_confidence' => 'low',
            ]],
            workItems: [[
                'id' => 91,
                'device_id' => 803,
                'status' => 'processing',
                'resolved_at' => date(DATE_ATOM),
            ]],
        );

        $result = $service->run();
        $codes = array_column($result['items'], 'anomaly_code');

        $this->assertContains('command_sent_but_not_executed', $codes);
        $this->assertContains('device_executed_but_state_not_synced', $codes);
        $this->assertContains('alert_recovered_but_workbench_open', $codes);
    }
}
