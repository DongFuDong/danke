<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Repository;

use App\Modules\RefundCenter\Domain\DTO\RefundQueryDto;
use App\Modules\RefundCenter\Domain\Entities\RefundOrder;

interface RefundOrderRepositoryInterface
{
    public function findByRefundNo(string $refundNo): ?RefundOrder;

    /**
     * @return list<RefundOrder>
     */
    public function query(RefundQueryDto $dto): array;

    public function save(RefundOrder $order): RefundOrder;
}
