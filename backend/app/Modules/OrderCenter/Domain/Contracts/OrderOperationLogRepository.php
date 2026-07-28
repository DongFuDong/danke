<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Domain\Contracts;

use App\Modules\OrderCenter\Domain\Entities\OrderOperationLog;

interface OrderOperationLogRepository
{
    public function save(OrderOperationLog $log): OrderOperationLog;

    /**
     * @return list<OrderOperationLog>
     */
    public function listByOrderNo(string $orderNo): array;
}
