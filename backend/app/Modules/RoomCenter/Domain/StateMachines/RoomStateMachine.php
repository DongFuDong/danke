<?php

declare(strict_types=1);

namespace App\Modules\RoomCenter\Domain\StateMachines;

use App\Modules\RoomCenter\Domain\Enums\RoomStateActionType;
use App\Modules\RoomCenter\Domain\Exceptions\RoomStateException;
use App\Modules\RoomCenter\Domain\Enums\RoomState;
use App\Modules\RoomCenter\Domain\Policies\RoomStateTransitionPolicy;
use App\Shared\Support\StateMachine\AbstractStateMachine;
use App\Shared\Support\StateMachine\DTO\StateTransitionLogDto;

class RoomStateMachine extends AbstractStateMachine
{
    public function __construct(
        private readonly ?RoomStateTransitionPolicy $transitionPolicy = null,
    ) {
    }

    /**
     * @return list<string>
     */
    public function states(): array
    {
        return array_map(
            static fn (RoomState $state): string => $state->value,
            RoomState::cases()
        );
    }

    /**
     * @return array<string, list<string>>
     */
    public function transitions(): array
    {
        return $this->policy()->transitionMap();
    }

    public function transition(
        string $fromState,
        string $toState,
        ?string $reason = null,
        array $context = [],
    ): StateTransitionLogDto {
        $from = RoomState::from($fromState);
        $to = RoomState::from($toState);
        $action = $reason ?? 'room_state_changed';
        $actionType = RoomStateActionType::tryFrom((string) ($context['action_type'] ?? RoomStateActionType::SYSTEM->value))
            ?? RoomStateActionType::SYSTEM;

        if (! $this->policy()->isAllowedAction($from, $to, $action, $actionType)) {
            throw RoomStateException::invalidTransitionByAction($from, $to, $action, $actionType);
        }

        return new StateTransitionLogDto(
            machine: static::class,
            fromState: $from->value,
            toState: $to->value,
            reason: $action,
            context: $context,
        );
    }

    private function policy(): RoomStateTransitionPolicy
    {
        return $this->transitionPolicy ?? new RoomStateTransitionPolicy();
    }
}
