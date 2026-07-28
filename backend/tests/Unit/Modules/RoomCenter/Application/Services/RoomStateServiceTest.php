<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\RoomCenter\Application\Services;

use App\Modules\RoomCenter\Application\Services\RoomStateConcurrencyGuard;
use App\Modules\RoomCenter\Application\Services\RoomStateProjectionUpdater;
use App\Modules\RoomCenter\Application\Services\RoomStateService;
use App\Modules\RoomCenter\Domain\Contracts\RoomRepository;
use App\Modules\RoomCenter\Domain\Contracts\RoomStateLogRepository;
use App\Modules\RoomCenter\Domain\Contracts\RoomStatusProjectionRepository;
use App\Modules\RoomCenter\Domain\Entities\Room;
use App\Modules\RoomCenter\Domain\Entities\RoomStateLog;
use App\Modules\RoomCenter\Domain\Entities\RoomStatusProjection;
use App\Modules\RoomCenter\Domain\Enums\RoomPublishStatus;
use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Enums\RoomType;
use App\Modules\RoomCenter\Domain\Exceptions\RoomStateException;
use App\Modules\RoomCenter\Domain\StateMachines\RoomStateMachine;
use App\Shared\Support\Lock\LockService;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use PHPUnit\Framework\TestCase;

class RoomStateServiceTest extends TestCase
{
    public function test_service_changes_state_writes_logs_and_updates_projection(): void
    {
        $roomRepository = new InMemoryRoomRepository([
            new Room(
                id: 101,
                storeId: 8,
                categoryId: 3,
                name: 'A01',
                roomType: RoomType::BILLIARDS,
                publishStatus: RoomPublishStatus::PUBLISHED,
            ),
        ]);
        $projectionRepository = new InMemoryRoomStatusProjectionRepository();
        $logRepository = new InMemoryRoomStateLogRepository();
        $service = $this->makeService($roomRepository, $projectionRepository, $logRepository);

        $reservation = $service->activateReservationHold(101, expectedStateVersion: 0);
        $started = $service->startUse(101, currentOrderId: 9001, expectedStateVersion: 1);
        $finished = $service->finishUse(101, currentOrderId: 9001, expectedStateVersion: 2);

        $this->assertSame(RoomState::RESERVED, $reservation->toState);
        $this->assertSame(RoomState::IN_USE, $started->toState);
        $this->assertSame(RoomState::WAIT_CLEAN, $finished->toState);
        $this->assertCount(3, $logRepository->logs);
        $this->assertSame(RoomState::WAIT_CLEAN, $projectionRepository->findByRoomId(101)?->currentState);
        $this->assertSame(9001, $projectionRepository->findByRoomId(101)?->currentOrderId);
        $this->assertSame(3, $projectionRepository->findByRoomId(101)?->stateVersion);
        $this->assertSame(9001, $roomRepository->findById(101)?->currentOrderId);
    }

    public function test_service_throws_business_exception_on_illegal_transition(): void
    {
        $roomRepository = new InMemoryRoomRepository([
            new Room(
                id: 102,
                storeId: 8,
                categoryId: 3,
                name: 'B01',
                roomType: RoomType::CHESS_CARD,
                publishStatus: RoomPublishStatus::PUBLISHED,
            ),
        ]);
        $projectionRepository = new InMemoryRoomStatusProjectionRepository([
            102 => new RoomStatusProjection(
                roomId: 102,
                storeId: 8,
                currentState: RoomState::CLEANING,
                stateVersion: 1,
            ),
        ]);
        $logRepository = new InMemoryRoomStateLogRepository();
        $service = $this->makeService($roomRepository, $projectionRepository, $logRepository);

        $this->expectException(RoomStateException::class);
        $this->expectExceptionMessage('Illegal room state transition');

        $service->activateReservationHold(102, expectedStateVersion: 1);
    }

    public function test_service_throws_business_exception_on_state_version_conflict(): void
    {
        $roomRepository = new InMemoryRoomRepository([
            new Room(
                id: 103,
                storeId: 8,
                categoryId: 3,
                name: 'C01',
                roomType: RoomType::BILLIARDS,
                publishStatus: RoomPublishStatus::PUBLISHED,
            ),
        ]);
        $projectionRepository = new InMemoryRoomStatusProjectionRepository([
            103 => new RoomStatusProjection(
                roomId: 103,
                storeId: 8,
                currentState: RoomState::IDLE,
                stateVersion: 2,
            ),
        ]);
        $logRepository = new InMemoryRoomStateLogRepository();
        $service = $this->makeService($roomRepository, $projectionRepository, $logRepository);

        $this->expectException(RoomStateException::class);
        $this->expectExceptionMessage('Room state version conflict');

        $service->activateReservationHold(103, expectedStateVersion: 1);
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
