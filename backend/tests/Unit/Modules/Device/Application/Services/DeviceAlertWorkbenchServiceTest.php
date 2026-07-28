<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Services;

use App\Modules\Device\Application\Services\DeviceAlertWorkbenchService;
use App\Modules\Device\Domain\Entities\DeviceAlert;
use App\Modules\Device\Domain\Enums\DeviceAlertLevel;
use App\Modules\Device\Domain\Enums\DeviceAlertType;
use PHPUnit\Framework\TestCase;

class DeviceAlertWorkbenchServiceTest extends TestCase
{
    public function test_same_alert_can_enter_workbench_and_update_status(): void
    {
        $service = new DeviceAlertWorkbenchService();

        $item = $service->ingestAlert(new DeviceAlert(
            id: 1,
            alertType: DeviceAlertType::DEVICE_OFFLINE,
            alertLevel: DeviceAlertLevel::WARNING,
            deviceId: 7001,
            message: 'Device offline.',
            context: ['store_id' => 55],
        ));

        $claimed = $service->claim((int) $item['id'], 99, 'ops');
        $closed = $service->close((int) $item['id'], 'recovered');

        $this->assertSame(DeviceAlertWorkbenchService::STATUS_PENDING, $item['status']);
        $this->assertSame(DeviceAlertWorkbenchService::STATUS_PROCESSING, $claimed['status']);
        $this->assertSame(DeviceAlertWorkbenchService::STATUS_RECOVERED, $closed['status']);
        $this->assertSame('ops', $claimed['assigned_name']);
    }
}
