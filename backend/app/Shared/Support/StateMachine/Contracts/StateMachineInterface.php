<?php

declare(strict_types=1);

namespace App\Shared\Support\StateMachine\Contracts;

use App\Shared\Support\StateMachine\DTO\StateTransitionLogDto;

interface StateMachineInterface
{
    /**
     * @return list<string>
     */
    public function states(): array;

    /**
     * @return array<string, list<string>>
     */
    public function transitions(): array;

    public function canTransition(string $fromState, string $toState): bool;

    public function assertCanTransition(string $fromState, string $toState): void;

    public function transition(
        string $fromState,
        string $toState,
        ?string $reason = null,
        array $context = [],
    ): StateTransitionLogDto;
}
