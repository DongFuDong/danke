<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\DTO\RefundExecutionDto;
use App\Modules\RefundCenter\Domain\Entities\RefundChannelRecord;
use App\Modules\RefundCenter\Domain\Entities\RefundOrder;

class RefundExecutionCoordinator
{
    public function __construct(
        private readonly RefundExecutionService $executionService,
    ) {
    }

    public function execute(RefundOrder $order, RefundExecutionDto $dto): RefundChannelRecord
    {
        return $this->executionService->startRefundExecution($order, $dto);
    }
}
