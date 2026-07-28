<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\Entities\RefundChannelRecord;
use App\Modules\RefundCenter\Repository\RefundChannelRecordRepositoryInterface;

final class InMemoryRefundChannelRecordRepository implements RefundChannelRecordRepositoryInterface
{
    /**
     * @var array<string, RefundChannelRecord>
     */
    private array $records = [];

    public function findByRefundNo(string $refundNo): ?RefundChannelRecord
    {
        return $this->records[$refundNo] ?? null;
    }

    public function save(RefundChannelRecord $record): RefundChannelRecord
    {
        $this->records[$record->refundNo] = $record;

        return $record;
    }
}
