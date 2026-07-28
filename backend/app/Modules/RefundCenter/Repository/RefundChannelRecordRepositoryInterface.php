<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Repository;

use App\Modules\RefundCenter\Domain\Entities\RefundChannelRecord;

interface RefundChannelRecordRepositoryInterface
{
    public function findByRefundNo(string $refundNo): ?RefundChannelRecord;

    public function save(RefundChannelRecord $record): RefundChannelRecord;
}
