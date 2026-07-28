<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Services;

use App\Modules\Device\Application\Services\DeviceBindingService;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceBindingRepository;
use PHPUnit\Framework\TestCase;

class DeviceBindingServiceTest extends TestCase
{
    public function test_carport_ids_are_split_into_multiple_device_bindings(): void
    {
        $repository = new InMemoryDeviceBindingRepository();
        $service = new DeviceBindingService($repository);

        $bindings = $service->bindRoomsFromCarportIds(
            deviceId: 88,
            storeId: 9,
            carportIds: '101, 102,101, 103',
            metadata: ['scene' => 'legacy_import'],
        );

        $this->assertCount(3, $bindings);
        $this->assertSame([101, 102, 103], array_column($bindings, 'room_id'));
        $this->assertSame(
            ['scene' => 'legacy_import', 'source' => 'carport_ids'],
            $bindings[0]['metadata'],
        );
    }
}
