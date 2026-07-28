<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Application\Services;

use App\Modules\RoomCenter\Domain\Contracts\RoomStatusProjectionRepository;
use App\Modules\RoomCenter\Domain\Entities\RoomStatusProjection;
use App\Modules\RoomCenter\Domain\Exceptions\RoomStateException;
use App\Shared\Support\Lock\LockKey;
use App\Shared\Support\Lock\LockService;
use App\Shared\Support\Lock\Exceptions\LockUnavailableException;

class RoomStateConcurrencyGuard
{
    public function __construct(
        private readonly LockService $lockService,
        private readonly RoomStatusProjectionRepository $projectionRepository,
        private readonly int $lockSeconds = 5,
    ) {
    }

    /**
     * @param callable(RoomStatusProjection): mixed $callback
     */
    public function guardedChange(
        int $roomId,
        int $storeId,
        int $expectedStateVersion,
        callable $callback,
    ): mixed {
        $lockKey = LockKey::scoped('room-state', (string) $storeId, (string) $roomId);

        try {
            return $this->lockService->withLock(
                $lockKey,
                $this->lockSeconds,
                function () use ($roomId, $storeId, $expectedStateVersion, $callback): mixed {
                    $projection = $this->projectionRepository->findForUpdate($roomId)
                        ?? RoomStatusProjection::bootstrap($roomId, $storeId);

                    if ($projection->stateVersion !== $expectedStateVersion) {
                        throw RoomStateException::stateVersionConflict(
                            $roomId,
                            $expectedStateVersion,
                            $projection->stateVersion
                        );
                    }

                    return $callback($projection);
                }
            );
        } catch (LockUnavailableException $exception) {
            throw RoomStateException::lockUnavailable($roomId, $exception);
        }
    }
}
