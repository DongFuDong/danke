<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\Entities\RefundOperationLog;
use App\Modules\RefundCenter\Repository\RefundOperationLogRepositoryInterface;

final class InMemoryRefundOperationLogRepository implements RefundOperationLogRepositoryInterface
{
    /**
     * @var list<RefundOperationLog>
     */
    public array $logs = [];

    public function save(RefundOperationLog $log): RefundOperationLog
    {
        $this->logs[] = $log;

        return $log;
    }
}
