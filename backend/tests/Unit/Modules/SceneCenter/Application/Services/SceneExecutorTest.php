<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\SceneCenter\Application\Services;

use App\Modules\Device\Domain\Contracts\DeviceBindingRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceRepositoryInterface;
use App\Modules\Device\Domain\DTO\DeviceCommandAcceptResult;
use App\Modules\Device\Domain\DTO\DeviceCommandRequest;
use App\Modules\Device\Domain\Entities\Device;
use App\Modules\Device\Domain\Entities\DeviceBinding;
use App\Modules\Device\Domain\Enums\CommandStatus;
use App\Modules\Device\Domain\Enums\DeviceKind;
use App\Modules\Device\Domain\Enums\DeviceStatus;
use App\Modules\Device\Domain\Enums\DeviceType;
use App\Modules\Device\Domain\Enums\DeviceTypeCode;
use App\Modules\Device\Domain\Enums\GatewayTypeCode;
use App\Modules\Device\Domain\Enums\ProtocolProfileCode;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceBindingRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceStateRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceStateSnapshotRepository;
use App\Modules\Order\Domain\Events\OrderCompleted;
use App\Modules\Order\Domain\Events\OrderRenewed;
use App\Modules\Order\Domain\Events\OrderStarted;
use App\Modules\Booking\Domain\Events\BookingNearStart;
use App\Modules\Room\Domain\Events\CleaningStarted;
use App\Modules\SceneCenter\Application\Templates\CleaningScene;
use App\Modules\SceneCenter\Application\Templates\OrderFinishedScene;
use App\Modules\SceneCenter\Application\Templates\OrderStartedScene;
use App\Modules\SceneCenter\Application\Templates\PrebookPreheatScene;
use App\Modules\SceneCenter\Application\Services\SceneDeviceSelector;
use App\Modules\SceneCenter\Application\Services\SceneExecutionCompensator;
use App\Modules\SceneCenter\Application\Services\SceneExecutionService;
use App\Modules\SceneCenter\Application\Services\SceneExecutor;
use App\Modules\SceneCenter\Application\Services\SceneTriggerResolver;
use App\Modules\SceneCenter\Domain\Contracts\SceneDeviceCommandBusInterface;
use App\Modules\SceneCenter\Domain\Enums\SceneCodes;
use App\Modules\SceneCenter\Infrastructure\Repositories\InMemorySceneCompensationTaskRepository;
use App\Modules\SceneCenter\Infrastructure\Repositories\InMemorySceneExecutionActionLogRepository;
use App\Modules\SceneCenter\Infrastructure\Repositories\InMemorySceneExecutionRepository;
use App\Modules\Device\Application\Services\DeviceStateSnapshotService;
use PHPUnit\Framework\TestCase;

class SceneExecutorTest extends TestCase
{
    public function test_order_start_turns_on_lights_and_aircon(): void
    {
        [$resolver, $executor, $commandBus] = $this->makeRuntime();

        $resolved = $resolver->resolve(new OrderStarted(
            orderNo: 'ORD-1001',
            orderId: 1001,
            storeId: 10,
            roomId: 501,
            context: ['store_id' => 10, 'room_id' => 501],
        ));

        $result = $executor->execute(
            $resolved['scene'],
            $resolved['version_id'],
            $resolved['actions'],
            $resolved['context'],
        );

        $commandTypes = array_map(
            static fn (DeviceCommandRequest $request): string => $request->commandType,
            $commandBus->requests,
        );

        $this->assertSame('success', $result['status']);
        $this->assertContains('DEVICE_ON', $commandTypes);
        $this->assertContains('AIRCON_CONTROL', $commandTypes);
    }

    public function test_order_end_turns_off_devices(): void
    {
        [$resolver, $executor, $commandBus] = $this->makeRuntime();

        $resolved = $resolver->resolve(new OrderCompleted(
            orderNo: 'ORD-1002',
            orderId: 1002,
            storeId: 10,
            roomId: 501,
            context: ['store_id' => 10, 'room_id' => 501],
        ));

        $result = $executor->execute(
            $resolved['scene'],
            $resolved['version_id'],
            $resolved['actions'],
            $resolved['context'],
        );

        $commandTypes = array_map(
            static fn (DeviceCommandRequest $request): string => $request->commandType,
            $commandBus->requests,
        );

        $this->assertSame('success', $result['status']);
        $this->assertContains('DEVICE_OFF', $commandTypes);
        $this->assertContains('AIRCON_CONTROL', $commandTypes);
    }

    public function test_booking_near_start_preheats_aircon(): void
    {
        [$resolver, $executor, $commandBus] = $this->makeRuntime();

        $resolved = $resolver->resolve(new BookingNearStart(
            reservationNo: 'BOOK-1003',
            context: ['store_id' => 10, 'room_id' => 501],
        ));

        $result = $executor->execute(
            $resolved['scene'],
            $resolved['version_id'],
            $resolved['actions'],
            $resolved['context'],
        );

        $this->assertSame('success', $result['status']);
        $this->assertCount(1, $commandBus->requests);
        $this->assertSame('AIRCON_CONTROL', $commandBus->requests[0]->commandType);
    }

    public function test_cleaning_entry_turns_on_light_and_opens_door(): void
    {
        [$resolver, $executor, $commandBus] = $this->makeRuntime();

        $resolved = $resolver->resolve(new CleaningStarted(
            storeId: 10,
            roomId: 501,
            context: ['store_id' => 10, 'room_id' => 501],
        ));

        $result = $executor->execute(
            $resolved['scene'],
            $resolved['version_id'],
            $resolved['actions'],
            $resolved['context'],
        );

        $commandTypes = array_map(
            static fn (DeviceCommandRequest $request): string => $request->commandType,
            $commandBus->requests,
        );

        $this->assertSame('success', $result['status']);
        $this->assertContains('OPEN_DOOR', $commandTypes);
        $this->assertContains('DEVICE_ON', $commandTypes);
    }

    public function test_renew_scene_does_not_reopen_door(): void
    {
        [$resolver, $executor, $commandBus] = $this->makeRuntime();

        $resolved = $resolver->resolve(new OrderRenewed(
            orderNo: 'ORD-1004',
            orderId: 1004,
            storeId: 10,
            roomId: 501,
            renewMinutes: 30,
            context: ['store_id' => 10, 'room_id' => 501],
        ));

        $result = $executor->execute(
            $resolved['scene'],
            $resolved['version_id'],
            $resolved['actions'],
            $resolved['context'],
        );

        $this->assertSame('success', $result['status']);
        $this->assertCount(0, $commandBus->requests);
    }

    public function test_failed_critical_action_creates_compensation_tasks_and_action_log(): void
    {
        $deviceRepository = new InMemoryDeviceRepository();
        $bindingRepository = new InMemoryDeviceBindingRepository();
        $this->seedRoomDevices($deviceRepository, $bindingRepository);

        $commandBus = new FakeSceneDeviceCommandBus(shouldFailFirst: true);
        $actionLogRepository = new InMemorySceneExecutionActionLogRepository();
        $compensationRepository = new InMemorySceneCompensationTaskRepository();
        $executionService = new SceneExecutionService(
            new InMemorySceneExecutionRepository(),
            $actionLogRepository,
        );
        $executor = new SceneExecutor(
            $executionService,
            new SceneDeviceSelector(
                $deviceRepository,
                $bindingRepository,
                require 'E:\\fudong\\online-code\\supereggshell-new\\backend\\config\\scene_room_orchestration.php',
            ),
            $commandBus,
            new SceneExecutionCompensator($compensationRepository),
            new DeviceStateSnapshotService(
                new InMemoryDeviceStateRepository(),
                new InMemoryDeviceStateSnapshotRepository(),
            ),
        );
        $resolver = new SceneTriggerResolver([
            new OrderStartedScene(),
            new OrderFinishedScene(),
            new PrebookPreheatScene(),
            new CleaningScene(),
        ]);

        $resolved = $resolver->resolve(new OrderStarted(
            orderNo: 'ORD-FAIL-1005',
            orderId: 1005,
            storeId: 10,
            roomId: 501,
            context: ['store_id' => 10, 'room_id' => 501],
        ));

        $result = $executor->execute(
            $resolved['scene'],
            $resolved['version_id'],
            $resolved['actions'],
            $resolved['context'],
        );

        $this->assertSame('manual_required', $result['status']);
        $this->assertCount(1, $actionLogRepository->all());
        $this->assertSame('FAILED', $actionLogRepository->all()[0]['status']);
        $this->assertSame('scene-command:1', $actionLogRepository->all()[0]['command_no']);
        $this->assertCount(3, $compensationRepository->all());
    }

    /**
     * @return array{0: SceneTriggerResolver, 1: SceneExecutor, 2: FakeSceneDeviceCommandBus}
     */
    private function makeRuntime(): array
    {
        $deviceRepository = new InMemoryDeviceRepository();
        $bindingRepository = new InMemoryDeviceBindingRepository();
        $this->seedRoomDevices($deviceRepository, $bindingRepository);

        $commandBus = new FakeSceneDeviceCommandBus();
        $executionService = new SceneExecutionService(
            new InMemorySceneExecutionRepository(),
            new InMemorySceneExecutionActionLogRepository(),
        );
        $executor = new SceneExecutor(
            $executionService,
            new SceneDeviceSelector(
                $deviceRepository,
                $bindingRepository,
                require 'E:\\fudong\\online-code\\supereggshell-new\\backend\\config\\scene_room_orchestration.php',
            ),
            $commandBus,
            new SceneExecutionCompensator(new InMemorySceneCompensationTaskRepository()),
            new DeviceStateSnapshotService(
                new InMemoryDeviceStateRepository(),
                new InMemoryDeviceStateSnapshotRepository(),
            ),
        );
        $resolver = new SceneTriggerResolver([
            new OrderStartedScene(),
            new OrderFinishedScene(),
            new PrebookPreheatScene(),
            new CleaningScene(),
        ]);

        return [$resolver, $executor, $commandBus];
    }

    private function seedRoomDevices(
        DeviceRepositoryInterface $deviceRepository,
        DeviceBindingRepositoryInterface $bindingRepository,
    ): void {
        $door = $deviceRepository->upsert(new Device(
            id: 10001,
            deviceNo: 'ROOM-501-DOOR',
            name: 'Room 501 Door',
            deviceKind: DeviceKind::ROOM_DEVICE,
            deviceType: DeviceType::ACCESS_CONTROL,
            deviceTypeCode: DeviceTypeCode::DOOR_LOCK,
            status: DeviceStatus::ACTIVE,
            gatewayTypeCode: GatewayTypeCode::K500,
            protocolProfileCode: ProtocolProfileCode::K500_RELAY,
            serialNo: 'SN-ROOM-501-DOOR',
        ));
        $light = $deviceRepository->upsert(new Device(
            id: 10002,
            deviceNo: 'ROOM-501-LIGHT',
            name: 'Room 501 Light',
            deviceKind: DeviceKind::ROOM_DEVICE,
            deviceType: DeviceType::LIGHTING,
            deviceTypeCode: DeviceTypeCode::LIGHT_GENERAL,
            status: DeviceStatus::ACTIVE,
            gatewayTypeCode: GatewayTypeCode::K500,
            protocolProfileCode: ProtocolProfileCode::K500_RELAY,
            serialNo: 'SN-ROOM-501-LIGHT',
        ));
        $aircon = $deviceRepository->upsert(new Device(
            id: 10003,
            deviceNo: 'ROOM-501-AIRCON',
            name: 'Room 501 Aircon',
            deviceKind: DeviceKind::ROOM_DEVICE,
            deviceType: DeviceType::POWER,
            deviceTypeCode: DeviceTypeCode::AIR_CONDITIONER,
            status: DeviceStatus::ACTIVE,
            gatewayTypeCode: GatewayTypeCode::K500,
            protocolProfileCode: ProtocolProfileCode::K500_RELAY,
            serialNo: 'SN-ROOM-501-AIRCON',
        ));
        $projector = $deviceRepository->upsert(new Device(
            id: 10004,
            deviceNo: 'ROOM-501-PROJECTOR',
            name: 'Room 501 Projector',
            deviceKind: DeviceKind::ROOM_DEVICE,
            deviceType: DeviceType::POWER,
            deviceTypeCode: DeviceTypeCode::PUBLIC_CONTROL_PANEL,
            status: DeviceStatus::ACTIVE,
            gatewayTypeCode: GatewayTypeCode::K500,
            protocolProfileCode: ProtocolProfileCode::K500_RELAY,
            metadata: ['scene_targets' => ['ROOM_PROJECTOR']],
            serialNo: 'SN-ROOM-501-PROJECTOR',
        ));

        foreach ([$door, $light, $aircon, $projector] as $device) {
            $bindingRepository->save(new DeviceBinding(
                id: null,
                deviceId: $device->id ?? 0,
                bindingType: 'room',
                storeId: 10,
                roomId: 501,
            ));
        }
    }
}

final class FakeSceneDeviceCommandBus implements SceneDeviceCommandBusInterface
{
    /**
     * @var list<DeviceCommandRequest>
     */
    public array $requests = [];

    public function __construct(
        private readonly bool $shouldFailFirst = false,
    ) {
    }

    public function dispatch(DeviceCommandRequest $request): DeviceCommandAcceptResult
    {
        $this->requests[] = $request;

        if ($this->shouldFailFirst && count($this->requests) === 1) {
            return new DeviceCommandAcceptResult(
                commandNo: 'scene-command:1',
                status: CommandStatus::FAILED,
                accepted: false,
                dispatchMode: $request->dispatchMode,
                message: 'Fake bus rejected the critical scene action.',
            );
        }

        return new DeviceCommandAcceptResult(
            commandNo: 'scene-command:' . count($this->requests),
            status: CommandStatus::SENT,
            accepted: true,
            dispatchMode: $request->dispatchMode,
            message: 'Accepted by fake scene device bus.',
        );
    }
}
