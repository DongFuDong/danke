<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Infrastructure\Repositories;

use App\Modules\OrderCenter\Domain\Contracts\OrderOperationLogRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderOperationLog;

class InMemoryOrderOperationLogRepository implements OrderOperationLogRepository
{
    /**
     * @var array<string, list<OrderOperationLog>>
     */
    private array $logs = [];

    private int $nextId = 1;

    public function save(OrderOperationLog $log): OrderOperationLog
    {
        $stored = new OrderOperationLog(
            id: $log->id ?? $this->nextId++,
            operationNo: $log->operationNo,
            orderNo: $log->orderNo,
            operationType: $log->operationType,
            operatorType: $log->operatorType,
            operatorId: $log->operatorId,
            occurredAt: $log->occurredAt,
            payload: $log->payload,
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
