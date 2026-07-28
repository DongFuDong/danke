<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Application\Services;

use App\Modules\RoomCenter\Domain\Contracts\RoomRepository;
use App\Modules\RoomCenter\Domain\Contracts\RoomStateLogRepository;
use App\Modules\RoomCenter\Domain\Entities\RoomStateLog;
use App\Modules\RoomCenter\Domain\Entities\RoomStatusProjection;
use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Enums\RoomStateActionType;
use App\Modules\RoomCenter\Domain\Events\RoomStateChanged;
use App\Modules\RoomCenter\Domain\Exceptions\RoomStateException;
use App\Modules\RoomCenter\Domain\StateMachines\RoomStateMachine;
use DateTimeImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Str;

class RoomStateService
{
    public function __construct(
        private readonly RoomRepository $roomRepository,
        private readonly RoomStateLogRepository $roomStateLogRepository,
        private readonly RoomStateProjectionUpdater $projectionUpdater,
        private readonly RoomStateConcurrencyGuard $concurrencyGuard,
        private readonly RoomStateMachine $roomStateMachine,
        private readonly ?Dispatcher $eventDispatcher = null,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     */
    public function changeState(
        int $roomId,
        RoomState $toStatus,
        string $action,
        RoomStateActionType $actionType = RoomStateActionType::SYSTEM,
        ?int $currentOrderId = null,
        int $expectedStateVersion = 0,
        string $operatorType = 'system',
        ?int $operatorId = null,
        string $source = 'room_state_service',
        ?string $traceId = null,
        ?string $reason = null,
        array $context = [],
    ): RoomStateChanged {
        $room = $this->roomRepository->findById($roomId);
        if ($room === null) {
            throw RoomStateException::roomNotFound($roomId);
        }

        $resolvedTraceId = $traceId
            ?? ($context['trace_id'] ?? null)
            ?? (app()->bound('request.trace_id') ? (string) app('request.trace_id') : (string) Str::ulid());

        /** @var RoomStateChanged $changed */
        $changed = $this->concurrencyGuard->guardedChange(
            $roomId,
            $room->storeId,
            $expectedStateVersion,
            function (RoomStatusProjection $projection) use (
                $room,
                $toStatus,
                $action,
                $actionType,
                $currentOrderId,
                $operatorType,
                $operatorId,
                $source,
                $resolvedTraceId,
                $reason,
                $context
            ): RoomStateChanged {
                $fromStatus = $projection->currentState;

                $this->roomStateMachine->transition(
                    $fromStatus->value,
                    $toStatus->value,
                    $action,
                    array_merge($context, ['action_type' => $actionType->value])
                );

                $changed = new RoomStateChanged(
                    roomId: $room->id ?? $roomId,
                    storeId: $room->storeId,
                    fromStatus: $fromStatus,
                    toStatus: $toStatus,
                    action: $action,
                    actionType: $actionType,
                    currentOrderId: $currentOrderId,
                    stateVersion: $projection->stateVersion + 1,
                    operatorType: $operatorType,
                    operatorId: $operatorId,
                    source: $source,
                    traceId: $resolvedTraceId,
                    reason: $reason,
                    occurredAt: new DateTimeImmutable(),
                    context: $context,
                );

                $this->roomStateLogRepository->append(RoomStateLog::fromEvent($changed));
                $this->projectionUpdater->apply($changed);
                $this->eventDispatcher?->dispatch($changed);

                return $changed;
            }
        );

        return $changed;
    }

    /**
     * @param array<string, mixed> $context
     */
    public function activateReservationHold(
        int $roomId,
        ?int $currentOrderId = null,
        int $expectedStateVersion = 0,
        array $context = [],
    ): RoomStateChanged {
        return $this->changeState(
            roomId: $roomId,
            toStatus: RoomState::WAIT_USE,
            action: 'reservation_hold_activated',
            actionType: RoomStateActionType::SYSTEM,
            currentOrderId: $currentOrderId,
            expectedStateVersion: $expectedStateVersion,
            source: 'reservation',
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function releaseReservationHold(
        int $roomId,
        int $expectedStateVersion = 0,
        array $context = [],
    ): RoomStateChanged {
        return $this->changeState(
            roomId: $roomId,
            toStatus: RoomState::IDLE,
            action: 'reservation_hold_released',
            actionType: RoomStateActionType::SYSTEM,
            expectedStateVersion: $expectedStateVersion,
            source: 'reservation',
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function startUse(
        int $roomId,
        ?int $currentOrderId,
        int $expectedStateVersion = 0,
        string $source = 'order',
        array $context = [],
    ): RoomStateChanged {
        return $this->changeState(
            roomId: $roomId,
            toStatus: RoomState::IN_USE,
            action: 'room_use_started',
            actionType: RoomStateActionType::SYSTEM,
            currentOrderId: $currentOrderId,
            expectedStateVersion: $expectedStateVersion,
            source: $source,
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function rollbackStartUse(
        int $roomId,
        ?int $currentOrderId = null,
        int $expectedStateVersion = 0,
        array $context = [],
    ): RoomStateChanged {
        return $this->changeState(
            roomId: $roomId,
            toStatus: RoomState::WAIT_USE,
            action: 'room_use_start_rolled_back',
            actionType: RoomStateActionType::SYSTEM,
            currentOrderId: $currentOrderId,
            expectedStateVersion: $expectedStateVersion,
            source: 'order_compensation',
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function finishUse(
        int $roomId,
        ?int $currentOrderId = null,
        int $expectedStateVersion = 0,
        array $context = [],
    ): RoomStateChanged {
        return $this->changeState(
            roomId: $roomId,
            toStatus: RoomState::WAIT_CLEAN,
            action: 'room_use_finished',
            actionType: RoomStateActionType::SYSTEM,
            currentOrderId: $currentOrderId,
            expectedStateVersion: $expectedStateVersion,
            source: 'order',
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function startClean(
        int $roomId,
        int $expectedStateVersion = 0,
        array $context = [],
    ): RoomStateChanged {
        return $this->changeState(
            roomId: $roomId,
            toStatus: RoomState::CLEANING,
            action: 'room_clean_started',
            actionType: RoomStateActionType::SYSTEM,
            expectedStateVersion: $expectedStateVersion,
            source: 'cleaning',
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function finishClean(
        int $roomId,
        int $expectedStateVersion = 0,
        array $context = [],
    ): RoomStateChanged {
        return $this->changeState(
            roomId: $roomId,
            toStatus: RoomState::IDLE,
            action: 'room_clean_finished',
            actionType: RoomStateActionType::SYSTEM,
            expectedStateVersion: $expectedStateVersion,
            source: 'cleaning',
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function lock(
        int $roomId,
        int $expectedStateVersion = 0,
        string $operatorType = 'staff',
        ?int $operatorId = null,
        ?string $reason = null,
        array $context = [],
    ): RoomStateChanged {
        return $this->changeState(
            roomId: $roomId,
            toStatus: RoomState::LOCKED,
            action: 'room_locked',
            actionType: RoomStateActionType::MANUAL,
            expectedStateVersion: $expectedStateVersion,
            operatorType: $operatorType,
            operatorId: $operatorId,
            source: 'merchant_manual',
            reason: $reason,
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function unlock(
        int $roomId,
        int $expectedStateVersion = 0,
        string $operatorType = 'staff',
        ?int $operatorId = null,
        ?string $reason = null,
        array $context = [],
    ): RoomStateChanged {
        return $this->changeState(
            roomId: $roomId,
            toStatus: RoomState::IDLE,
            action: 'room_unlocked',
            actionType: RoomStateActionType::MANUAL,
            expectedStateVersion: $expectedStateVersion,
            operatorType: $operatorType,
            operatorId: $operatorId,
            source: 'merchant_manual',
            reason: $reason,
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function disable(
        int $roomId,
        int $expectedStateVersion = 0,
        string $operatorType = 'staff',
        ?int $operatorId = null,
        ?string $reason = null,
        array $context = [],
    ): RoomStateChanged {
        return $this->changeState(
            roomId: $roomId,
            toStatus: RoomState::DISABLED,
            action: 'room_disabled',
            actionType: RoomStateActionType::MANUAL,
            expectedStateVersion: $expectedStateVersion,
            operatorType: $operatorType,
            operatorId: $operatorId,
            source: 'merchant_manual',
            reason: $reason,
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function enable(
        int $roomId,
        int $expectedStateVersion = 0,
        string $operatorType = 'staff',
        ?int $operatorId = null,
        ?string $reason = null,
        array $context = [],
    ): RoomStateChanged {
        return $this->changeState(
            roomId: $roomId,
            toStatus: RoomState::IDLE,
            action: 'room_enabled',
            actionType: RoomStateActionType::MANUAL,
            expectedStateVersion: $expectedStateVersion,
            operatorType: $operatorType,
            operatorId: $operatorId,
            source: 'merchant_manual',
            reason: $reason,
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function markMaintenance(
        int $roomId,
        int $expectedStateVersion = 0,
        string $operatorType = 'staff',
        ?int $operatorId = null,
        ?string $reason = null,
        array $context = [],
    ): RoomStateChanged {
        return $this->changeState(
            roomId: $roomId,
            toStatus: RoomState::MAINTENANCE,
            action: 'room_marked_maintenance',
            actionType: RoomStateActionType::MANUAL,
            expectedStateVersion: $expectedStateVersion,
            operatorType: $operatorType,
            operatorId: $operatorId,
            source: 'merchant_manual',
            reason: $reason,
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function clearMaintenance(
        int $roomId,
        int $expectedStateVersion = 0,
        string $operatorType = 'staff',
        ?int $operatorId = null,
        ?string $reason = null,
        array $context = [],
    ): RoomStateChanged {
        return $this->changeState(
            roomId: $roomId,
            toStatus: RoomState::IDLE,
            action: 'room_maintenance_cleared',
            actionType: RoomStateActionType::MANUAL,
            expectedStateVersion: $expectedStateVersion,
            operatorType: $operatorType,
            operatorId: $operatorId,
            source: 'merchant_manual',
            reason: $reason,
            context: $context,
        );
    }
}
