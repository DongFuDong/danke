<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Domain\Contracts;

use App\Modules\OrderCenter\Domain\Entities\OrderStateLog;

interface OrderStateLogRepository
{
    public function save(OrderStateLog $log): OrderStateLog;

    /**
     * @return list<OrderStateLog>
     */
    public function listByOrderNo(string $orderNo): array;
}
