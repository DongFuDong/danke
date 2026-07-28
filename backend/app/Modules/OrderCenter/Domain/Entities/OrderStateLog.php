<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Domain\Entities;

use DateTimeImmutable;

final readonly class OrderStateLog
{
    /**
     * @param array<string, mixed>|null $context
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $logNo,
        public string $orderNo,
        public string $stateMachine,
        public string $fromState,
        public string $toState,
        public string $action,
        public DateTimeImmutable $occurredAt,
        public ?array $context = null,
        public ?array $meta = null,
    ) {
    }
}
