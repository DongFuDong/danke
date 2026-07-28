<?php

declare(strict_types=1);

namespace App\Shared\Support\StateMachine;

use App\Shared\Support\StateMachine\Contracts\StateMachineInterface;
use App\Shared\Support\StateMachine\DTO\StateTransitionLogDto;
use App\Shared\Support\StateMachine\Exceptions\InvalidStateTransitionException;

abstract class AbstractStateMachine implements StateMachineInterface
{
    /**
     * @return list<string>
     */
    abstract public function states(): array;

    /**
     * @return array<string, list<string>>
     */
    abstract public function transitions(): array;

    public function canTransition(string $fromState, string $toState): bool
    {
        if (! $this->isDefinedState($fromState) || ! $this->isDefinedState($toState)) {
            return false;
        }

        return in_array($toState, $this->transitions()[$fromState] ?? [], true);
    }

    public function assertCanTransition(string $fromState, string $toState): void
    {
        if (! $this->isDefinedState($fromState)) {
            throw InvalidStateTransitionException::undefinedState(
                $this->machineName(),
                $fromState
            );
        }

        if (! $this->isDefinedState($toState)) {
            throw InvalidStateTransitionException::undefinedState(
                $this->machineName(),
                $toState
            );
        }

        if (! $this->canTransition($fromState, $toState)) {
            throw InvalidStateTransitionException::transitionNotAllowed(
                $this->machineName(),
                $fromState,
                $toState
            );
        }
    }

    public function transition(
        string $fromState,
        string $toState,
        ?string $reason = null,
        array $context = [],
    ): StateTransitionLogDto {
        $this->assertCanTransition($fromState, $toState);

        return new StateTransitionLogDto(
            machine: $this->machineName(),
            fromState: $fromState,
            toState: $toState,
            reason: $reason,
            context: $context,
        );
    }

    protected function machineName(): string
    {
        return static::class;
    }

    protected function isDefinedState(string $state): bool
    {
        return in_array($state, $this->states(), true);
    }
}
