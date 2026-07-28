<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Room\Application\Services;

use App\Modules\RoomCenter\Application\Services\RoomStateConcurrencyGuard;
use App\Modules\RoomCenter\Application\Services\RoomStateProjectionUpdater;
use App\Modules\RoomCenter\Application\Services\RoomStateService;
use App\Modules\RoomCenter\Domain\Contracts\RoomRepository;
use App\Modules\RoomCenter\Domain\Contracts\RoomStateLogRepository;
use App\Modules\RoomCenter\Domain\Contracts\RoomStatusProjectionRepository;
use App\Modules\RoomCenter\Domain\Entities\Room;
use App\Modules\RoomCenter\Domain\Entities\RoomStateLog;
use App\Modules\RoomCenter\Domain\Entities\RoomStatusProjection;
use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Enums\RoomType;
use App\Modules\RoomCenter\Domain\Exceptions\RoomStateException;
use App\Modules\RoomCenter\Domain\StateMachines\RoomStateMachine;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use App\Shared\Support\Lock\LockService;
use PHPUnit\Framework\TestCase;

class RoomStateServiceTest extends TestCase
{
    public function test_service_writes_logs_and_projection_for_full_runtime_flow(): void
    {
        $roomRepository = new InMemoryRoomRepository([
            new Room(
                id: 101,
                storeId: 8,
                roomTypeId: 3,
                name: 'A01',
                businessType: RoomType::BILLIARDS,
                status: 'published'
            ),
        ]);
        $projectionRepository = new InMemoryRoomStatusProjectionRepository();
        $logRepository = new InMemoryRoomStateLogRepository();
        $service = $this->makeService($roomRepository, $projectionRepository, $logRepository);

        $waitUse = $service->activateReservationHold(
            101,
            expectedStateVersion: 0,
            context: ['trace_id' => 'trace-reserve']
        );
        $started = $service->startUse(
            101,
            currentOrderId: 9001,
            expectedStateVersion: 1,
            context: ['trace_id' => 'trace-start']
        );
        $finished = $service->finishUse(
            101,
            currentOrderId: 9001,
            expectedStateVersion: 2,
            context: ['trace_id' => 'trace-finish']
        );

        $this->assertSame(RoomState::WAIT_USE, $waitUse->toStatus);
        $this->assertSame(RoomState::IN_USE, $started->toStatus);
        $this->assertSame(RoomState::WAIT_CLEAN, $finished->toStatus);
        $this->assertCount(3, $logRepository->logs);
        $this->assertSame('reservation', $logRepository->logs[0]->source);
        $this->assertSame('trace-reserve', $logRepository->logs[0]->traceId);
        $this->assertSame('room_use_started', $logRepository->logs[1]->action);
        $this->assertSame('trace-start', $logRepository->logs[1]->traceId);
        $this->assertSame(RoomState::WAIT_CLEAN, $projectionRepository->findByRoomId(101)?->currentState);
        $this->assertSame(9001, $projectionRepository->findByRoomId(101)?->currentOrderId);
        $this->assertSame(3, $projectionRepository->findByRoomId(101)?->stateVersion);
        $this->assertSame('room_use_finished', $projectionRepository->findByRoomId(101)?->lastAction);
        $this->assertSame('published', $roomRepository->findById(101)?->status);
    }

    public function test_service_supports_manual_lock_and_maintenance_actions(): void
    {
        $roomRepository = new InMemoryRoomRepository([
            new Room(
                id: 102,
                storeId: 8,
                roomTypeId: 3,
                name: 'B01',
                businessType: RoomType::CHESS_CARD,
                status: 'published'
            ),
        ]);
        $projectionRepository = new InMemoryRoomStatusProjectionRepository([
            102 => new RoomStatusProjection(
                roomId: 102,
                storeId: 8,
                currentState: RoomState::WAIT_CLEAN,
                stateVersion: 1,
            ),
        ]);
        $logRepository = new InMemoryRoomStateLogRepository();
        $service = $this->makeService($roomRepository, $projectionRepository, $logRepository);

        $locked = $service->lock(
            102,
            expectedStateVersion: 1,
            operatorType: 'staff',
            operatorId: 77,
            reason: 'temporary close',
            context: ['trace_id' => 'trace-lock']
        );

        $this->assertSame(RoomState::LOCKED, $locked->toStatus);
        $this->assertSame('staff', $locked->operatorType);
        $this->assertSame(77, $locked->operatorId);
        $this->assertSame('temporary close', $locked->reason);
        $this->assertSame('merchant_manual', $locked->source);
        $this->assertSame('trace-lock', $locked->traceId);
    }

    public function test_service_throws_business_exception_on_illegal_transition(): void
    {
        $roomRepository = new InMemoryRoomRepository([
            new Room(
                id: 103,
                storeId: 8,
                roomTypeId: 3,
                name: 'C01',
                businessType: RoomType::BILLIARDS,
                status: 'published'
            ),
        ]);
        $projectionRepository = new InMemoryRoomStatusProjectionRepository([
            103 => new RoomStatusProjection(
                roomId: 103,
                storeId: 8,
                currentState: RoomState::CLEANING,
                stateVersion: 1,
            ),
        ]);
        $logRepository = new InMemoryRoomStateLogRepository();
        $service = $this->makeService($roomRepository, $projectionRepository, $logRepository);

        $this->expectException(RoomStateException::class);
        $this->expectExceptionMessage('Illegal room state transition');

        $service->startUse(103, currentOrderId: 10001, expectedStateVersion: 1);
    }

    public function test_service_throws_business_exception_on_state_version_conflict(): void
    {
        $roomRepository = new InMemoryRoomRepository([
            new Room(
                id: 104,
                storeId: 8,
                roomTypeId: 3,
                name: 'D01',
                businessType: RoomType::BILLIARDS,
                status: 'published'
            ),
        ]);
        $projectionRepository = new InMemoryRoomStatusProjectionRepository([
            104 => new RoomStatusProjection(
                roomId: 104,
                storeId: 8,
                currentState: RoomState::IDLE,
                stateVersion: 2,
            ),
        ]);
        $logRepository = new InMemoryRoomStateLogRepository();
        $service = $this->makeService($roomRepository, $projectionRepository, $logRepository);

        $this->expectException(RoomStateException::class);
        $this->expectExceptionMessage('Room state version conflict');

        $service->activateReservationHold(104, expectedStateVersion: 1);
    }

    private function makeService(
        InMemoryRoomRepository $roomRepository,
        InMemoryRoomStatusProjectionRepository $projectionRepository,
        InMemoryRoomStateLogRepository $logRepository,
    ): RoomStateService {
        $lockService = new LockService(new InMemoryLockStore());
        $projectionUpdater = new RoomStateProjectionUpdater($projectionRepository, $roomRepository);
        $guard = new RoomStateConcurrencyGuard($lockService, $projectionRepository);

        return new RoomStateService(
            roomRepository: $roomRepository,
            roomStateLogRepository: $logRepository,
            projectionUpdater: $projectionUpdater,
            concurrencyGuard: $guard,
            roomStateMachine: new RoomStateMachine(),
        );
    }
}

final class InMemoryRoomRepository implements RoomRepository
{
    /**
     * @var array<int, Room>
     */
    private array $rooms = [];

    /**
     * @param list<Room> $rooms
     */
    public function __construct(array $rooms = [])
    {
        foreach ($rooms as $room) {
            if ($room->id !== null) {
                $this->rooms[$room->id] = $room;
            }
        }
    }

    public function findById(int $roomId): ?Room
    {
        return $this->rooms[$roomId] ?? null;
    }

    public function findByLegacyCarportId(int $legacyCarportId): ?Room
    {
        foreach ($this->rooms as $room) {
            if ($room->legacyCarportId === $legacyCarportId) {
                return $room;
            }
        }

        return null;
    }

    public function search(array $filters = []): array
    {
        return array_values($this->rooms);
    }

    public function save(Room $room): Room
    {
        if ($room->id !== null) {
            $this->rooms[$room->id] = $room;
        }

        return $room;
    }
}

final class InMemoryRoomStatusProjectionRepository implements RoomStatusProjectionRepository
{
    /**
     * @var array<int, RoomStatusProjection>
     */
    private array $items = [];

    /**
     * @param array<int, RoomStatusProjection> $items
     */
    public function __construct(array $items = [])
    {
        $this->items = $items;
    }

    public function findByRoomId(int $roomId): ?RoomStatusProjection
    {
        return $this->items[$roomId] ?? null;
    }

    public function findForUpdate(int $roomId): ?RoomStatusProjection
    {
        return $this->findByRoomId($roomId);
    }

    public function save(RoomStatusProjection $projection): RoomStatusProjection
    {
        $this->items[$projection->roomId] = $projection;

        return $projection;
    }

    public function search(array $filters = []): array
    {
        return array_values($this->items);
    }
}

final class InMemoryRoomStateLogRepository implements RoomStateLogRepository
{
    /**
     * @var list<RoomStateLog>
     */
    public array $logs = [];

    public function append(RoomStateLog $log): RoomStateLog
    {
        $this->logs[] = $log;

        return $log;
    }

    public function listByRoomId(int $roomId): array
    {
        return array_values(array_filter(
            $this->logs,
            static fn (RoomStateLog $log): bool => $log->roomId === $roomId
        ));
    }
}

final class InMemoryLockStore implements LockStoreInterface
{
    /**
     * @var array<string, string>
     */
    private array $locks = [];

    public function acquire(string $key, int $seconds, string $owner): bool
    {
        if (isset($this->locks[$key])) {
            return false;
        }

        $this->locks[$key] = $owner;

        return true;
    }

    public function release(string $key, string $owner): bool
    {
        if (($this->locks[$key] ?? null) !== $owner) {
            return false;
        }

        unset($this->locks[$key]);

        return true;
    }

    public function forceRelease(string $key): void
    {
        unset($this->locks[$key]);
    }
}
