<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Infrastructure\Repositories;

use App\Modules\OrderCenter\Domain\Contracts\OrderStateLogRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderStateLog;

class InMemoryOrderStateLogRepository implements OrderStateLogRepository
{
    /**
     * @var array<string, list<OrderStateLog>>
     */
    private array $logs = [];

    private int $nextId = 1;

    public function save(OrderStateLog $log): OrderStateLog
    {
        $stored = new OrderStateLog(
            id: $log->id ?? $this->nextId++,
            logNo: $log->logNo,
            orderNo: $log->orderNo,
            stateMachine: $log->stateMachine,
            fromState: $log->fromState,
            toState: $log->toState,
            action: $log->action,
            occurredAt: $log->occurredAt,
            context: $log->context,
            meta: $log->meta,
        );

        $this->logs[$stored->orderNo] ??= [];
        $this->logs[$stored->orderNo][] = $stored;

        return $stored;
    }

    public function listByOrderNo(string $orderNo): array
    {
        return $this->logs[$orderNo] ?? [];
    }
}
