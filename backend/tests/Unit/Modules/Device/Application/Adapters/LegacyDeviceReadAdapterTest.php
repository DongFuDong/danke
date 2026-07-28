<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Adapters;

use App\Modules\Device\Application\Adapters\LegacyDeviceReadAdapter;
use App\Modules\Device\Domain\Enums\DeviceTypeCode;
use App\Modules\Device\Domain\Enums\ProtocolProfileCode;
use PHPUnit\Framework\TestCase;

class LegacyDeviceReadAdapterTest extends TestCase
{
    public function test_type_and_sub_type_are_mapped_to_device_type_code(): void
    {
        $adapter = new LegacyDeviceReadAdapter();

        $ambient = $adapter->resolveDeviceTypeCode(2, 13);
        $doorLock = $adapter->resolveDeviceTypeCode(4, 0);
        $k500Gateway = $adapter->resolveDeviceTypeCode(9, 0);

        $this->assertSame(DeviceTypeCode::LIGHT_AMBIENT, $ambient);
        $this->assertSame(DeviceTypeCode::DOOR_LOCK, $doorLock);
        $this->assertSame(DeviceTypeCode::GATEWAY_K500, $k500Gateway);
    }

    public function test_lock_type_is_mapped_to_protocol_profile_code(): void
    {
        $adapter = new LegacyDeviceReadAdapter();

        $timer = $adapter->resolveProtocolProfileCode(2, 4);
        $box = $adapter->resolveProtocolProfileCode(3, 4);
        $chessBox = $adapter->resolveProtocolProfileCode(4, 4);
        $gatewayDefault = $adapter->resolveProtocolProfileCode(null, 9);

        $this->assertSame(ProtocolProfileCode::LOW_DEVICE_TIMER, $timer);
        $this->assertSame(ProtocolProfileCode::LOW_DEVICE_BOX, $box);
        $this->assertSame(ProtocolProfileCode::LOW_DEVICE_CHESS_BOX, $chessBox);
        $this->assertSame(ProtocolProfileCode::K500_RELAY, $gatewayDefault);
    }

    public function test_gateway_device_id_is_kept_as_parent_relation(): void
    {
        $adapter = new LegacyDeviceReadAdapter();

        $devices = $adapter->mapStoreDeviceRows([
            [
                'id' => 101,
                'device_no' => 'LOCK-101',
                'name' => 'Room Lock',
                'type' => 4,
                'gateway_device_id' => 9001,
                'store_id' => 7,
                'carport_id' => 501,
                'status' => 1,
            ],
        ]);

        $this->assertCount(1, $devices);
        $this->assertSame(9001, $devices[0]->gatewayDeviceId);
    }
}
