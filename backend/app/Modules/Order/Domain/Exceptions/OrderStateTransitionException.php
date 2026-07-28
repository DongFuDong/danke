<?php

declare(strict_types=1);

namespace App\Modules\Order\Domain\Exceptions;

use DomainException;

class OrderStateTransitionException extends DomainException
{
    public static function undefinedState(
        string $machine,
        string $state,
        ?string $action = null,
    ): self {
        return new self(sprintf(
            '[%s] Undefined order state "%s"%s.',
            $machine,
            $state,
            $action !== null ? sprintf(' for action "%s"', $action) : ''
        ));
    }

    public static function transitionNotAllowed(
        string $machine,
        string $fromState,
        string $toState,
        ?string $action = null,
    ): self {
        return new self(sprintf(
            '[%s] Invalid order state transition from "%s" to "%s"%s.',
            $machine,
            $fromState,
            $toState,
            $action !== null ? sprintf(' for action "%s"', $action) : ''
        ));
    }
}
