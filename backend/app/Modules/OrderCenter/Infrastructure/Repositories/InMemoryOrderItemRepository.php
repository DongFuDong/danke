<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Infrastructure\Repositories;

use App\Modules\OrderCenter\Domain\Contracts\OrderItemRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderItem;

class InMemoryOrderItemRepository implements OrderItemRepository
{
    /**
     * @var array<string, list<OrderItem>>
     */
    private array $items = [];

    private int $nextId = 1;

    public function saveMany(array $items): array
    {
        $saved = [];

        foreach ($items as $item) {
            $stored = new OrderItem(
                id: $item->id ?? $this->nextId++,
                orderNo: $item->orderNo,
                itemType: $item->itemType,
                resourceId: $item->resourceId,
                resourceName: $item->resourceName,
                quantity: $item->quantity,
                unitPrice: $item->unitPrice,
                lineAmount: $item->lineAmount,
                meta: $item->meta,
                roomId: $item->roomId,
                startAt: $item->startAt,
                endAt: $item->endAt,
                sourceChannel: $item->sourceChannel,
                priceSnapshot: $item->priceSnapshot,
            );

            $this->items[$stored->orderNo] ??= [];
            $this->items[$stored->orderNo][] = $stored;
            $saved[] = $stored;
        }

        return $saved;
    }

    public function listByOrderNo(string $orderNo): array
    {
        return $this->items[$orderNo] ?? [];
    }
}
