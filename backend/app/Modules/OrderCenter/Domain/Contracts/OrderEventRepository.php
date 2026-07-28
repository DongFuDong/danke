<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Domain\Contracts;

use App\Modules\OrderCenter\Domain\Entities\OrderEvent;

interface OrderEventRepository
{
    public function save(OrderEvent $event): OrderEvent;

    /**
     * @return list<OrderEvent>
     */
    public function listByOrderNo(string $orderNo): array;
}
