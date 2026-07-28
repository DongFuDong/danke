<?php

declare(strict_types=1);

namespace App\Modules\Room\Application\Services;

use App\Modules\Room\Infrastructure\Repositories\DbRoomStatusProjectionRepository;
use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Exceptions\RoomStateException;
use Illuminate\Support\Facades\Schema;

class OrderRoomStateCoordinator
{
    private readonly RoomRuntimeStateServiceFactory $roomRuntimeStateServiceFactory;

    private readonly DbRoomStatusProjectionRepository $projectionRepository;

    public function __construct(
        ?RoomRuntimeStateServiceFactory $roomRuntimeStateServiceFactory = null,
        ?DbRoomStatusProjectionRepository $projectionRepository = null,
    ) {
        $this->roomRuntimeStateServiceFactory = $roomRuntimeStateServiceFactory ?? new RoomRuntimeStateServiceFactory();
        $this->projectionRepository = $projectionRepository ?? new DbRoomStatusProjectionRepository();
    }

    /**
     * @param array<string, mixed> $context
     */
    public function moveToWaitUse(int $roomId, ?int $orderId = null, array $context = []): void
    {
        if (! $this->canUseRoomStateTables()) {
            return;
        }

        $projection = $this->projectionRepository->findByRoomId($roomId);
        if ($projection?->currentState === RoomState::WAIT_USE) {
            return;
        }

        if ($projection !== null && $projection->currentState !== RoomState::IDLE) {
            return;
        }

        $this->attemptStateChange(
            callback: fn () => $this->roomRuntimeStateServiceFactory->make()->activateReservationHold(
                roomId: $roomId,
                currentOrderId: $orderId,
                expectedStateVersion: $projection?->stateVersion ?? 0,
                context: $context,
            ),
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function moveToInUse(int $roomId, ?int $orderId = null, array $context = []): void
    {
        if (! $this->canUseRoomStateTables()) {
            return;
        }

        $projection = $this->projectionRepository->findByRoomId($roomId);
        if ($projection?->currentState === RoomState::IN_USE) {
            return;
        }

        $expectedStateVersion = $projection?->stateVersion ?? 0;

        $this->attemptStateChange(
            callback: fn () => $this->roomRuntimeStateServiceFactory->make()->startUse(
                roomId: $roomId,
                currentOrderId: $orderId,
                expectedStateVersion: $expectedStateVersion,
                source: 'order_event',
                context: $context,
            ),
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function moveBackToWaitUse(int $roomId, ?int $orderId = null, array $context = []): void
    {
        if (! $this->canUseRoomStateTables()) {
            return;
        }

        $projection = $this->projectionRepository->findByRoomId($roomId);
        if ($projection?->currentState === RoomState::WAIT_USE) {
            return;
        }

        if ($projection === null || $projection->currentState !== RoomState::IN_USE) {
            return;
        }

        $this->attemptStateChange(
            callback: fn () => $this->roomRuntimeStateServiceFactory->make()->rollbackStartUse(
                roomId: $roomId,
                currentOrderId: $orderId,
                expectedStateVersion: $projection->stateVersion,
                context: $context,
            ),
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function releaseReservationHold(int $roomId, array $context = []): void
    {
        if (! $this->canUseRoomStateTables()) {
            return;
        }

        $projection = $this->projectionRepository->findByRoomId($roomId);
        if ($projection?->currentState === RoomState::IDLE) {
            return;
        }

        if ($projection === null || $projection->currentState !== RoomState::WAIT_USE) {
            return;
        }

        $this->attemptStateChange(
            callback: fn () => $this->roomRuntimeStateServiceFactory->make()->releaseReservationHold(
                roomId: $roomId,
                expectedStateVersion: $projection->stateVersion,
                context: $context,
            ),
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function moveToWaitClean(int $roomId, ?int $orderId = null, array $context = []): void
    {
        if (! $this->canUseRoomStateTables()) {
            return;
        }

        $projection = $this->projectionRepository->findByRoomId($roomId);
        if ($projection?->currentState === RoomState::WAIT_CLEAN) {
            return;
        }

        if ($projection !== null && $projection->currentState !== RoomState::IN_USE) {
            return;
        }

        $this->attemptStateChange(
            callback: fn () => $this->roomRuntimeStateServiceFactory->make()->finishUse(
                roomId: $roomId,
                currentOrderId: $orderId,
                expectedStateVersion: $projection?->stateVersion ?? 0,
                context: $context,
            ),
        );
    }

    private function attemptStateChange(callable $callback): void
    {
        try {
            $callback();
        } catch (RoomStateException $exception) {
            if (in_array($exception->errorCode(), [
                RoomStateException::ERROR_INVALID_ACTION,
                RoomStateException::ERROR_INVALID_TRANSITION,
                RoomStateException::ERROR_STATE_VERSION_CONFLICT,
                RoomStateException::ERROR_ROOM_NOT_FOUND,
            ], true)) {
                return;
            }

            throw $exception;
        }
    }

    private function canUseRoomStateTables(): bool
    {
        return Schema::hasTable('rooms')
            && Schema::hasTable('room_status_projections')
            && Schema::hasTable('room_state_logs');
    }
}
