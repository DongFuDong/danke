<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Application\Services;

use App\Modules\RefundCenter\Domain\Entities\RefundOperationLog;
use App\Modules\RefundCenter\Domain\Enums\RefundOperationType;
use App\Modules\RefundCenter\Repository\RefundOperationLogRepositoryInterface;
use DateTimeImmutable;

class RefundOperationLogService
{
    public function __construct(
        private readonly ?RefundOperationLogRepositoryInterface $repository = null,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function log(
        string $refundNo,
        RefundOperationType $operationType,
        string $operatorType,
        ?int $operatorId = null,
        ?string $remark = null,
        array $payload = [],
    ): RefundOperationLog {
        $log = new RefundOperationLog(
            id: null,
            refundNo: $refundNo,
            operationType: $operationType,
            operatorType: $operatorType,
            operatorId: $operatorId,
            remark: $remark,
            payload: $payload,
            createdAt: new DateTimeImmutable(),
        );

        return $this->repository?->save($log) ?? $log;
    }
}
