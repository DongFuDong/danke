<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Adapters;

use App\Modules\Device\Application\Adapters\LegacyDeviceCommandCompatAdapter;
use PHPUnit\Framework\TestCase;

class LegacyDeviceCommandCompatAdapterTest extends TestCase
{
    public function test_legacy_open_door_entry_maps_into_unified_command_request(): void
    {
        $adapter = new LegacyDeviceCommandCompatAdapter();

        $request = $adapter->fromLegacy('/api/device/openDoor', [
            'device_id' => 101,
            'store_id' => 11,
            'carport_id' => 22,
            'order_id' => 33,
            'order_no' => 'ORD-1001',
            'door_number' => 2,
            'duration' => 3,
            'uid' => 99,
            'idempotency_key' => 'legacy-open-door-1',
        ]);

        $this->assertSame('OPEN_DOOR', $request->commandType);
        $this->assertSame(101, $request->deviceId);
        $this->assertSame('LEGACY_COMPAT_API', $request->requestSource);
        $this->assertSame('ORD-1001', $request->requestSourceNo);
        $this->assertSame(99, $request->requestActorId);
        $this->assertSame(2, $request->businessPayload['door_number']);
        $this->assertSame(3, $request->businessPayload['duration']);
        $this->assertSame('legacy-open-door-1', $request->idempotencyKey);
    }
}
