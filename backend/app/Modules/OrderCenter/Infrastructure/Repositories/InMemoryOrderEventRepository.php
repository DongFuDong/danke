<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Infrastructure\Repositories;

use App\Modules\OrderCenter\Domain\Contracts\OrderEventRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderEvent;

class InMemoryOrderEventRepository implements OrderEventRepository
{
    /**
     * @var array<string, list<OrderEvent>>
     */
    private array $events = [];

    private int $nextId = 1;

    public function save(OrderEvent $event): OrderEvent
    {
        $stored = new OrderEvent(
            id: $event->id ?? $this->nextId++,
            orderNo: $event->orderNo,
            eventName: $event->eventName,
            occurredAt: $event->occurredAt,
            payload: $event->payload,
            meta: $event->meta,
            eventNo: $event->eventNo,
        );

        $this->events[$stored->orderNo] ??= [];
        $this->events[$stored->orderNo][] = $stored;

        return $stored;
    }

    public function listByOrderNo(string $orderNo): array
    {
        return $this->events[$orderNo] ?? [];
    }
}
