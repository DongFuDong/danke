<?php

declare(strict_types=1);

namespace App\Modules\Room\Application\Services;

use App\Modules\Room\Domain\StateMachines\RoomStateMachine;
use App\Modules\Room\Infrastructure\Lock\LocalLockStore;
use App\Modules\Room\Infrastructure\Repositories\DbRoomCenterRoomRepository;
use App\Modules\Room\Infrastructure\Repositories\DbRoomStateLogRepository;
use App\Modules\Room\Infrastructure\Repositories\DbRoomStatusProjectionRepository;
use App\Modules\RoomCenter\Application\Services\RoomStateConcurrencyGuard;
use App\Modules\RoomCenter\Application\Services\RoomStateProjectionUpdater;
use App\Modules\RoomCenter\Application\Services\RoomStateService;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use App\Shared\Support\Lock\LockService;

class RoomRuntimeStateServiceFactory
{
    public function make(): RoomStateService
    {
        $roomRepository = new DbRoomCenterRoomRepository();
        $projectionRepository = new DbRoomStatusProjectionRepository();
        $logRepository = new DbRoomStateLogRepository();
        $lockStore = app()->environment('testing')
            ? new LocalLockStore()
            : app(LockStoreInterface::class);

        return new RoomStateService(
            roomRepository: $roomRepository,
            roomStateLogRepository: $logRepository,
            projectionUpdater: new RoomStateProjectionUpdater($projectionRepository, $roomRepository),
            concurrencyGuard: new RoomStateConcurrencyGuard(new LockService($lockStore), $projectionRepository),
            roomStateMachine: new RoomStateMachine(),
        );
    }
}
