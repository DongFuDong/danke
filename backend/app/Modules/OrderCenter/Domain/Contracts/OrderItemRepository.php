<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Domain\Contracts;

use App\Modules\OrderCenter\Domain\Entities\OrderItem;

interface OrderItemRepository
{
    /**
     * @param list<OrderItem> $items
     * @return list<OrderItem>
     */
    public function saveMany(array $items): array;

    /**
     * @return list<OrderItem>
     */
    public function listByOrderNo(string $orderNo): array;
}
