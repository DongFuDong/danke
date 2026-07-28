<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\Policies;

use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Enums\RoomStateActionType;

class RoomStateTransitionPolicy
{
    /**
     * @return array<string, array{type: RoomStateActionType, from: list<RoomState>, to: RoomState}>
     */
    public function actionMap(): array
    {
        return [
            'reservation_hold_activated' => [
                'type' => RoomStateActionType::SYSTEM,
                'from' => [RoomState::IDLE],
                'to' => RoomState::WAIT_USE,
            ],
            'reservation_hold_released' => [
                'type' => RoomStateActionType::SYSTEM,
                'from' => [RoomState::WAIT_USE],
                'to' => RoomState::IDLE,
            ],
            'room_use_started' => [
                'type' => RoomStateActionType::SYSTEM,
                'from' => [RoomState::IDLE, RoomState::WAIT_USE],
                'to' => RoomState::IN_USE,
            ],
            'room_use_start_rolled_back' => [
                'type' => RoomStateActionType::SYSTEM,
                'from' => [RoomState::IN_USE],
                'to' => RoomState::WAIT_USE,
            ],
            'room_use_finished' => [
                'type' => RoomStateActionType::SYSTEM,
                'from' => [RoomState::IN_USE],
                'to' => RoomState::WAIT_CLEAN,
            ],
            'room_clean_started' => [
                'type' => RoomStateActionType::SYSTEM,
                'from' => [RoomState::WAIT_CLEAN],
                'to' => RoomState::CLEANING,
            ],
            'room_clean_finished' => [
                'type' => RoomStateActionType::SYSTEM,
                'from' => [RoomState::CLEANING],
                'to' => RoomState::IDLE,
            ],
            'room_locked' => [
                'type' => RoomStateActionType::MANUAL,
                'from' => [RoomState::IDLE, RoomState::WAIT_USE, RoomState::WAIT_CLEAN],
                'to' => RoomState::LOCKED,
            ],
            'room_unlocked' => [
                'type' => RoomStateActionType::MANUAL,
                'from' => [RoomState::LOCKED],
                'to' => RoomState::IDLE,
            ],
            'room_marked_maintenance' => [
                'type' => RoomStateActionType::MANUAL,
                'from' => [RoomState::IDLE, RoomState::WAIT_USE, RoomState::WAIT_CLEAN, RoomState::LOCKED],
                'to' => RoomState::MAINTENANCE,
            ],
            'room_maintenance_cleared' => [
                'type' => RoomStateActionType::MANUAL,
                'from' => [RoomState::MAINTENANCE],
                'to' => RoomState::IDLE,
            ],
            'room_disabled' => [
                'type' => RoomStateActionType::MANUAL,
                'from' => [RoomState::IDLE, RoomState::WAIT_USE, RoomState::WAIT_CLEAN, RoomState::LOCKED, RoomState::MAINTENANCE],
                'to' => RoomState::DISABLED,
            ],
            'room_enabled' => [
                'type' => RoomStateActionType::MANUAL,
                'from' => [RoomState::DISABLED],
                'to' => RoomState::IDLE,
            ],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public function transitionMap(): array
    {
        $map = [];

        foreach ($this->actionMap() as $definition) {
            foreach ($definition['from'] as $fromState) {
                $map[$fromState->value] ??= [];
                if (! in_array($definition['to']->value, $map[$fromState->value], true)) {
                    $map[$fromState->value][] = $definition['to']->value;
                }
            }
        }

        return $map;
    }

    /**
     * @return list<string>
     */
    public function allowedTargets(RoomState $fromState): array
    {
        return $this->transitionMap()[$fromState->value] ?? [];
    }

    public function isAllowedAction(
        RoomState $fromState,
        RoomState $toState,
        string $action,
        RoomStateActionType $actionType,
    ): bool {
        $definition = $this->actionMap()[$action] ?? null;
        if ($definition === null) {
            return false;
        }

        if ($definition['type'] !== $actionType) {
            return false;
        }

        if ($definition['to'] !== $toState) {
            return false;
        }

        return in_array($fromState, $definition['from'], true);
    }
}
