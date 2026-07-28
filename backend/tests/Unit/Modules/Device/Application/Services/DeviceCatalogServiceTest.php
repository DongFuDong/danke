<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Services;

use App\Modules\Device\Application\Adapters\LegacyDeviceReadAdapter;
use App\Modules\Device\Application\Services\DeviceCatalogService;
use App\Modules\Device\Domain\Entities\Device;
use App\Modules\Device\Domain\Enums\DeviceKind;
use App\Modules\Device\Domain\Enums\DeviceStatus;
use App\Modules\Device\Domain\Enums\DeviceType;
use App\Modules\Device\Domain\Enums\DeviceTypeCode;
use App\Modules\Device\Domain\Enums\GatewayTypeCode;
use App\Modules\Device\Domain\Enums\ProtocolProfileCode;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceBindingRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceCapabilityRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceConfigRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceStateRepository;
use PHPUnit\Framework\TestCase;

class DeviceCatalogServiceTest extends TestCase
{
    public function test_new_truth_has_priority_over_legacy_adapter_reads(): void
    {
        $deviceRepository = new InMemoryDeviceRepository();
        $bindingRepository = new InMemoryDeviceBindingRepository();
        $capabilityRepository = new InMemoryDeviceCapabilityRepository();
        $configRepository = new InMemoryDeviceConfigRepository();
        $stateRepository = new InMemoryDeviceStateRepository();

        $device = $deviceRepository->upsert(new Device(
            id: null,
            deviceNo: 'NEW-LOCK-1',
            name: 'New Truth Lock',
            deviceKind: DeviceKind::ROOM_DEVICE,
            deviceType: DeviceType::ACCESS_CONTROL,
            deviceTypeCode: DeviceTypeCode::DOOR_LOCK,
            status: DeviceStatus::ACTIVE,
            gatewayTypeCode: GatewayTypeCode::K500,
            protocolProfileCode: ProtocolProfileCode::K500_RELAY,
            gatewayDeviceId: 9001,
            metadata: ['source' => 'new_truth_seed'],
        ));

        $bindingRepository->save(new \App\Modules\Device\Domain\Entities\DeviceBinding(
            id: null,
            deviceId: $device->id ?? 0,
            bindingType: 'room',
            storeId: 11,
            roomId: 301,
        ));

        $service = new DeviceCatalogService(
            $deviceRepository,
            $bindingRepository,
            $capabilityRepository,
            $configRepository,
            $stateRepository,
            new LegacyDeviceReadAdapter(),
        );

        $result = $service->query(
            filters: ['store_id' => 11],
            legacySources: [
                'store_devices' => [
                    [
                        'id' => 999,
                        'device_no' => 'LEGACY-LOCK-999',
                        'name' => 'Legacy Lock',
                        'type' => 4,
                        'store_id' => 11,
                        'carport_id' => 301,
                        'status' => 1,
                    ],
                ],
            ],
        );

        $this->assertSame('new_truth', $result['source']);
        $this->assertCount(1, $result['items']);
        $this->assertSame('NEW-LOCK-1', $result['items'][0]['device_no']);
        $this->assertSame('new_truth', $result['items'][0]['source']);
    }
}
