<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Device\Application\Services;

use App\Modules\Device\Application\Adapters\K500Adapter;
use App\Modules\Device\Application\Adapters\LegacyCoordinatorAdapter;
use App\Modules\Device\Application\Services\CommandDispatcher;
use App\Modules\Device\Application\Services\DeviceCommandApplicationService;
use App\Modules\Device\Application\Services\DeviceCommandLogService;
use App\Modules\Device\Application\Support\AdapterResolver;
use App\Modules\Device\Application\Support\ProtocolPayloadBuilder;
use App\Modules\Device\Domain\DTO\DeviceCommandRequest;
use App\Modules\Device\Domain\Entities\Device;
use App\Modules\Device\Domain\Entities\DeviceBinding;
use App\Modules\Device\Domain\Entities\DeviceCapability;
use App\Modules\Device\Domain\Entities\DeviceConfig;
use App\Modules\Device\Domain\Entities\DeviceGateway;
use App\Modules\Device\Domain\Enums\DeviceKind;
use App\Modules\Device\Domain\Enums\DeviceStatus;
use App\Modules\Device\Domain\Enums\DeviceType;
use App\Modules\Device\Domain\Enums\DeviceTypeCode;
use App\Modules\Device\Domain\Enums\GatewayType;
use App\Modules\Device\Domain\Enums\GatewayTypeCode;
use App\Modules\Device\Domain\Enums\ProtocolProfileCode;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceBindingRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceCapabilityRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceCommandRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceConfigRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceGatewayRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceRepository;
use App\Shared\Support\Idempotency\IdempotencyService;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Shared\Support\Idempotency\InMemoryIdempotencyRecordRepository;
use Tests\Unit\Shared\Support\Lock\InMemoryLockStore;

class DeviceCommandApplicationServiceTest extends TestCase
{
    public function test_duplicate_clicks_are_idempotent(): void
    {
        [$service, $commandRepository] = $this->makeService();

        $request = new DeviceCommandRequest(
            commandType: 'OPEN_DOOR',
            deviceId: 101,
            requestSource: 'merchant.manual',
            requestSourceNo: 'manual-1001',
            requestActorType: 'merchant',
            requestActorId: 99,
            storeId: 11,
            roomId: 22,
            businessPayload: ['door_number' => 1, 'duration' => 1],
            idempotencyKey: 'dup-key-1',
        );

        $first = $service->dispatch($request);
        $second = $service->dispatch($request);

        $this->assertTrue($first->accepted);
        $this->assertFalse($first->deduplicated);
        $this->assertTrue($second->accepted);
        $this->assertTrue($second->deduplicated);
        $this->assertSame($first->commandNo, $second->commandNo);
        $this->assertCount(1, $commandRepository->all());
    }

    public function test_routing_to_wrong_adapter_fails(): void
    {
        [$service] = $this->makeService(
            withProtocolConfig: false,
            capabilityCode: 'aircon.control',
            protocolProfileCode: ProtocolProfileCode::NONE,
            gatewayTypeCode: GatewayTypeCode::NONE,
        );

        $this->expectException(\App\Modules\Device\Application\Exceptions\DeviceCommandException::class);
        $this->expectExceptionCode(\App\Modules\Device\Application\Exceptions\DeviceCommandException::ADAPTER_NOT_FOUND);

        $service->dispatch(new DeviceCommandRequest(
            commandType: 'AIRCON_CONTROL',
            deviceId: 101,
            requestSource: 'merchant.manual',
            requestSourceNo: 'manual-1002',
            requestActorType: 'merchant',
            requestActorId: 99,
            businessPayload: ['temp' => 24],
        ));
    }

    public function test_missing_parameter_fails(): void
    {
        [$service] = $this->makeService(capabilityCode: 'aircon.control');

        $this->expectException(\App\Modules\Device\Application\Exceptions\DeviceCommandException::class);
        $this->expectExceptionCode(\App\Modules\Device\Application\Exceptions\DeviceCommandException::PARAMETER_INVALID);

        $service->dispatch(new DeviceCommandRequest(
            commandType: 'AIRCON_CONTROL',
            deviceId: 101,
            requestSource: 'merchant.manual',
            requestSourceNo: 'manual-1003',
            requestActorType: 'merchant',
            requestActorId: 99,
            businessPayload: ['mode' => 'cool'],
        ));
    }

    public function test_adapter_level_dispatch_failure_is_recorded_as_failed(): void
    {
        $deviceRepository = new InMemoryDeviceRepository();
        $gatewayRepository = new InMemoryDeviceGatewayRepository();
        $bindingRepository = new InMemoryDeviceBindingRepository();
        $capabilityRepository = new InMemoryDeviceCapabilityRepository();
        $configRepository = new InMemoryDeviceConfigRepository();
        $commandRepository = new InMemoryDeviceCommandRepository();
        $logRepository = new InMemoryDeviceCommandLogRepository();

        $deviceRepository->upsert(new Device(
            id: 101,
            deviceNo: 'K500-LOCK-101',
            name: 'Room Lock',
            deviceKind: DeviceKind::ROOM_DEVICE,
            deviceType: DeviceType::ACCESS_CONTROL,
            deviceTypeCode: DeviceTypeCode::DOOR_LOCK,
            status: DeviceStatus::ACTIVE,
            gatewayTypeCode: GatewayTypeCode::K500,
            protocolProfileCode: ProtocolProfileCode::K500_RELAY,
            gatewayId: 201,
            gatewayDeviceId: 201,
        ));

        $gatewayRepository->upsert(new DeviceGateway(
            id: 201,
            gatewayNo: 'GW-201',
            name: 'K500 Gateway',
            gatewayType: GatewayType::IOT_BRIDGE,
            gatewayTypeCode: GatewayTypeCode::K500,
            status: DeviceStatus::ACTIVE,
            protocolProfileCode: ProtocolProfileCode::K500_RELAY,
        ));

        $bindingRepository->save(new DeviceBinding(
            id: null,
            deviceId: 101,
            bindingType: 'room',
            storeId: 11,
            roomId: 22,
        ));

        $capabilityRepository->replaceForDevice(101, [
            new DeviceCapability(
                id: null,
                deviceId: 101,
                capabilityCode: 'door.open',
                readable: true,
                writable: true,
                executable: true,
            ),
        ]);

        $configRepository->upsert(new DeviceConfig(
            id: null,
            deviceId: 101,
            configKey: 'protocol_type',
            configValue: ['value' => 'k500'],
        ));

        $rejectingAdapter = new class extends K500Adapter {
            public function dispatch(\App\Modules\Device\Domain\DTO\ProtocolDispatchEnvelope $envelope): \App\Modules\Device\Domain\DTO\ProtocolDispatchResult
            {
                return new \App\Modules\Device\Domain\DTO\ProtocolDispatchResult(
                    acceptedByTransport: false,
                    transportStatus: 'transport_rejected',
                    errorCode: 'transport_rejected',
                    errorMessage: 'Vendor rejected command.',
                );
            }
        };

        $service = new DeviceCommandApplicationService(
            $deviceRepository,
            $gatewayRepository,
            $bindingRepository,
            $capabilityRepository,
            $configRepository,
            $commandRepository,
            new DeviceCommandLogService($logRepository),
            new CommandDispatcher(
                new AdapterResolver([$rejectingAdapter]),
                new ProtocolPayloadBuilder(),
            ),
            new IdempotencyService(new InMemoryIdempotencyRecordRepository()),
            new InMemoryLockStore(),
        );

        $result = $service->dispatch(new DeviceCommandRequest(
            commandType: 'OPEN_DOOR',
            deviceId: 101,
            requestSource: 'merchant.manual',
            requestSourceNo: 'manual-1006',
            requestActorType: 'merchant',
            requestActorId: 99,
            businessPayload: ['door_number' => 1, 'duration' => 1],
        ));

        $persisted = $commandRepository->findByCommandNo($result->commandNo);

        $this->assertSame('FAILED', $result->status->value);
        $this->assertFalse($result->deduplicated);
        $this->assertNotNull($persisted);
        $this->assertSame('FAILED', $persisted?->status->value);
        $this->assertSame('Vendor rejected command.', $persisted?->failureReason);
    }

    public function test_device_not_bound_fails(): void
    {
        [$service] = $this->makeService(withBinding: false);

        $this->expectException(\App\Modules\Device\Application\Exceptions\DeviceCommandException::class);
        $this->expectExceptionCode(\App\Modules\Device\Application\Exceptions\DeviceCommandException::DEVICE_NOT_BOUND);

        $service->dispatch(new DeviceCommandRequest(
            commandType: 'OPEN_DOOR',
            deviceId: 101,
            requestSource: 'merchant.manual',
            requestSourceNo: 'manual-1004',
            requestActorType: 'merchant',
            requestActorId: 99,
            businessPayload: ['door_number' => 1, 'duration' => 1],
        ));
    }

    public function test_capability_mismatch_fails(): void
    {
        [$service] = $this->makeService(capabilityCode: 'monitor.snapshot');

        $this->expectException(\App\Modules\Device\Application\Exceptions\DeviceCommandException::class);
        $this->expectExceptionCode(\App\Modules\Device\Application\Exceptions\DeviceCommandException::CAPABILITY_MISMATCH);

        $service->dispatch(new DeviceCommandRequest(
            commandType: 'OPEN_DOOR',
            deviceId: 101,
            requestSource: 'merchant.manual',
            requestSourceNo: 'manual-1005',
            requestActorType: 'merchant',
            requestActorId: 99,
            businessPayload: ['door_number' => 1, 'duration' => 1],
        ));
    }

    /**
     * @return array{0: DeviceCommandApplicationService, 1: InMemoryDeviceCommandRepository}
     */
    private function makeService(
        bool $withBinding = true,
        bool $withProtocolConfig = true,
        string $capabilityCode = 'door.open',
        ProtocolProfileCode $protocolProfileCode = ProtocolProfileCode::K500_RELAY,
        GatewayTypeCode $gatewayTypeCode = GatewayTypeCode::K500,
    ): array {
        $deviceRepository = new InMemoryDeviceRepository();
        $gatewayRepository = new InMemoryDeviceGatewayRepository();
        $bindingRepository = new InMemoryDeviceBindingRepository();
        $capabilityRepository = new InMemoryDeviceCapabilityRepository();
        $configRepository = new InMemoryDeviceConfigRepository();
        $commandRepository = new InMemoryDeviceCommandRepository();
        $logRepository = new InMemoryDeviceCommandLogRepository();

        $deviceRepository->upsert(new Device(
            id: 101,
            deviceNo: 'K500-LOCK-101',
            name: 'Room Lock',
            deviceKind: DeviceKind::ROOM_DEVICE,
            deviceType: DeviceType::ACCESS_CONTROL,
            deviceTypeCode: DeviceTypeCode::DOOR_LOCK,
            status: DeviceStatus::ACTIVE,
            gatewayTypeCode: $gatewayTypeCode,
            protocolProfileCode: $protocolProfileCode,
            gatewayId: 201,
            gatewayDeviceId: 201,
        ));

        $gatewayRepository->upsert(new DeviceGateway(
            id: 201,
            gatewayNo: 'GW-201',
            name: 'K500 Gateway',
            gatewayType: GatewayType::IOT_BRIDGE,
            gatewayTypeCode: $gatewayTypeCode,
            status: DeviceStatus::ACTIVE,
            protocolProfileCode: $protocolProfileCode,
        ));

        if ($withBinding) {
            $bindingRepository->save(new DeviceBinding(
                id: null,
                deviceId: 101,
                bindingType: 'room',
                storeId: 11,
                roomId: 22,
            ));
        }

        $capabilityRepository->replaceForDevice(101, [
            new DeviceCapability(
                id: null,
                deviceId: 101,
                capabilityCode: $capabilityCode,
                readable: true,
                writable: true,
                executable: true,
            ),
        ]);

        if ($withProtocolConfig) {
            $configRepository->upsert(new DeviceConfig(
                id: null,
                deviceId: 101,
                configKey: 'protocol_type',
                configValue: ['value' => 'k500'],
            ));
            $configRepository->upsert(new DeviceConfig(
                id: null,
                deviceId: 101,
                configKey: 'control_path_code',
                configValue: ['value' => 'door_access'],
            ));
        }

        $dispatcher = new CommandDispatcher(
            new AdapterResolver([
                new K500Adapter(),
                new LegacyCoordinatorAdapter(),
            ]),
            new ProtocolPayloadBuilder(),
        );

        $service = new DeviceCommandApplicationService(
            $deviceRepository,
            $gatewayRepository,
            $bindingRepository,
            $capabilityRepository,
            $configRepository,
            $commandRepository,
            new DeviceCommandLogService($logRepository),
            $dispatcher,
            new IdempotencyService(new InMemoryIdempotencyRecordRepository()),
            new InMemoryLockStore(),
        );

        return [$service, $commandRepository];
    }
}
