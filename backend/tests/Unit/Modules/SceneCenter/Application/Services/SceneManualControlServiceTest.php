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
use App\Modules\SceneCenter\Application\Policies\MemberSceneRolePolicy;
use App\Modules\SceneCenter\Application\Policies\ScenePolicyCatalog;
use App\Modules\SceneCenter\Application\Policies\ShareVisitorSceneRolePolicy;
use App\Modules\SceneCenter\Application\Policies\StaffSceneRolePolicy;
use App\Modules\SceneCenter\Application\Policies\StoreManagerSceneRolePolicy;
use App\Modules\SceneCenter\Application\Services\SceneDeviceSelector;
use App\Modules\SceneCenter\Application\Services\SceneExecutionCompensator;
use App\Modules\SceneCenter\Application\Services\SceneExecutionService;
use App\Modules\SceneCenter\Application\Services\SceneExecutor;
use App\Modules\SceneCenter\Application\Services\SceneManualControlService;
use App\Modules\SceneCenter\Application\Services\ScenePolicyService;
use App\Modules\SceneCenter\Domain\Contracts\SceneDeviceCommandBusInterface;
use App\Modules\SceneCenter\Domain\DTO\SceneManualControlRequest;
use App\Modules\SceneCenter\Domain\Enums\SceneActorRoles;
use App\Modules\SceneCenter\Domain\Enums\SceneTargetSelectors;
use App\Modules\SceneCenter\Domain\Exceptions\ScenePolicyViolationException;
use App\Modules\SceneCenter\Infrastructure\Repositories\InMemorySceneCompensationTaskRepository;
use App\Modules\SceneCenter\Infrastructure\Repositories\InMemorySceneExecutionActionLogRepository;
use App\Modules\SceneCenter\Infrastructure\Repositories\InMemorySceneExecutionRepository;
use App\Modules\Device\Application\Services\DeviceStateSnapshotService;
use PHPUnit\Framework\TestCase;

class SceneManualControlServiceTest extends TestCase
{
    public function test_share_visitor_without_token_is_rejected(): void
    {
        $service = $this->makeService()[0];

        $this->expectException(ScenePolicyViolationException::class);

        $service->execute(new SceneManualControlRequest(
            roleCode: SceneActorRoles::SHARE_VISITOR,
            actorType: 'share_visitor',
            actorId: 8001,
            targetSelectorCode: SceneTargetSelectors::ROOM_PROJECTOR,
            commandType: 'TURN_ON',
            roomId: 501,
            context: [
                'share_control_token_valid' => false,
            ],
        ));
    }

    public function test_store_manager_can_open_main_gate_through_manual_scene(): void
    {
        [$service, $bus] = $this->makeService();

        $result = $service->execute(new SceneManualControlRequest(
            roleCode: SceneActorRoles::STORE_MANAGER,
            actorType: 'merchant',
            actorId: 9001,
            targetSelectorCode: SceneTargetSelectors::STORE_MAIN_GATE,
            commandType: 'OPEN_DOOR',
            storeId: 10,
            context: [
                'store_scope_valid' => true,
            ],
        ));

        $this->assertSame('success', $result['status']);
        $this->assertCount(1, $bus->requests);
        $this->assertSame('OPEN_DOOR', $bus->requests[0]->commandType);
    }

    /**
     * @return array{0: SceneManualControlService, 1: FakeManualSceneDeviceCommandBus}
     */
    private function makeService(): array
    {
        $deviceRepository = new InMemoryDeviceRepository();
        $bindingRepository = new InMemoryDeviceBindingRepository();
        $this->seedDevices($deviceRepository, $bindingRepository);

        $bus = new FakeManualSceneDeviceCommandBus();
        $executor = new SceneExecutor(
            new SceneExecutionService(
                new InMemorySceneExecutionRepository(),
                new InMemorySceneExecutionActionLogRepository(),
            ),
            new SceneDeviceSelector(
                $deviceRepository,
                $bindingRepository,
                require 'E:\\fudong\\online-code\\supereggshell-new\\backend\\config\\scene_room_orchestration.php',
            ),
            $bus,
            new SceneExecutionCompensator(new InMemorySceneCompensationTaskRepository()),
            new DeviceStateSnapshotService(
                new InMemoryDeviceStateRepository(),
                new InMemoryDeviceStateSnapshotRepository(),
            ),
        );

        $service = new SceneManualControlService(
            new ScenePolicyService(new ScenePolicyCatalog([
                new MemberSceneRolePolicy(),
                new ShareVisitorSceneRolePolicy(),
                new StaffSceneRolePolicy(),
                new StoreManagerSceneRolePolicy(),
            ])),
            $executor,
        );

        return [$service, $bus];
    }

    private function seedDevices(
        DeviceRepositoryInterface $deviceRepository,
        DeviceBindingRepositoryInterface $bindingRepository,
    ): void {
        $mainGate = $deviceRepository->upsert(new Device(
            id: 11001,
            deviceNo: 'STORE-10-MAIN-GATE',
            name: 'Store 10 Main Gate',
            deviceKind: DeviceKind::PUBLIC_DEVICE,
            deviceType: DeviceType::ACCESS_CONTROL,
            deviceTypeCode: DeviceTypeCode::DOOR_LOCK,
            status: DeviceStatus::ACTIVE,
            gatewayTypeCode: GatewayTypeCode::K500,
            protocolProfileCode: ProtocolProfileCode::K500_RELAY,
            serialNo: 'SN-STORE-10-GATE',
        ));
        $projector = $deviceRepository->upsert(new Device(
            id: 11002,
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

        $bindingRepository->save(new DeviceBinding(
            id: null,
            deviceId: $mainGate->id ?? 0,
            bindingType: 'store',
            storeId: 10,
            publicAreaCode: 'main_gate',
        ));
        $bindingRepository->save(new DeviceBinding(
            id: null,
            deviceId: $projector->id ?? 0,
            bindingType: 'room',
            storeId: 10,
            roomId: 501,
        ));
    }
}

final class FakeManualSceneDeviceCommandBus implements SceneDeviceCommandBusInterface
{
    /**
     * @var list<DeviceCommandRequest>
     */
    public array $requests = [];

    public function dispatch(DeviceCommandRequest $request): DeviceCommandAcceptResult
    {
        $this->requests[] = $request;

        return new DeviceCommandAcceptResult(
            commandNo: 'manual-scene-command:' . count($this->requests),
            status: CommandStatus::SENT,
            accepted: true,
            dispatchMode: $request->dispatchMode,
            message: 'Accepted by fake manual scene device bus.',
        );
    }
}
