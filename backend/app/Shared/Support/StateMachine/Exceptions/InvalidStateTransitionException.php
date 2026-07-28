<?php

declare(strict_types=1);

namespace App\Shared\Support\StateMachine\Exceptions;

use LogicException;

class InvalidStateTransitionException extends LogicException
{
    public static function undefinedState(
        string $machine,
        string $state
    ): self {
        return new self(sprintf(
            '[%s] Undefined state "%s".',
            $machine,
            $state
        ));
    }

    public static function transitionNotAllowed(
        string $machine,
        string $fromState,
        string $toState
    ): self {
        return new self(sprintf(
            '[%s] Invalid state transition from "%s" to "%s".',
            $machine,
            $fromState,
            $toState
        ));
    }
}
