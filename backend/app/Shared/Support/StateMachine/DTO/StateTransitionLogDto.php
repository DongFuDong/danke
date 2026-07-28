<?php

declare(strict_types=1);

namespace App\Shared\Support\StateMachine\DTO;

final readonly class StateTransitionLogDto
{
    public function __construct(
        public string $machine,
        public string $fromState,
        public string $toState,
        public ?string $reason = null,
        public array $context = [],
    ) {
    }

    public function toArray(): array
    {
        return [
            'machine' => $this->machine,
            'from_state' => $this->fromState,
            'to_state' => $this->toState,
            'reason' => $this->reason,
            'context' => $this->context,
        ];
    }
}
