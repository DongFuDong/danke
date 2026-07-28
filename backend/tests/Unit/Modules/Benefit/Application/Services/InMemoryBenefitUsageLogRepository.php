<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Benefit\Application\Services;

use App\Modules\Benefit\Domain\Contracts\BenefitUsageLogRepositoryInterface;
use App\Modules\Benefit\Domain\DTO\BenefitUsageLogDto;

class InMemoryBenefitUsageLogRepository implements BenefitUsageLogRepositoryInterface
{
    /**
     * @var array<int, BenefitUsageLogDto>
     */
    private array $logs = [];

    /**
     * @var array<string, BenefitUsageLogDto>
     */
    private array $byIdempotencyKey = [];

    private int $nextId = 1;

    public function findByIdempotencyKey(?string $idempotencyKey): ?BenefitUsageLogDto
    {
        if ($idempotencyKey === null || $idempotencyKey === '') {
            return null;
        }

        return $this->byIdempotencyKey[$idempotencyKey] ?? null;
    }

    public function create(BenefitUsageLogDto $log): BenefitUsageLogDto
    {
        $persisted = new BenefitUsageLogDto(
            id: $this->nextId++,
            usageNo: $log->usageNo,
            memberBenefitId: $log->memberBenefitId,
            benefitNo: $log->benefitNo,
            templateId: $log->templateId,
            userId: $log->userId,
            actionType: $log->actionType,
            quantity: $log->quantity,
            beforeBalance: $log->beforeBalance,
            afterBalance: $log->afterBalance,
            sourceModule: $log->sourceModule,
            sourceType: $log->sourceType,
            sourceId: $log->sourceId,
            sourceNo: $log->sourceNo,
            idempotencyKey: $log->idempotencyKey,
            operatorType: $log->operatorType,
            operatorId: $log->operatorId,
            remark: $log->remark,
            occurredAt: $log->occurredAt,
        );

        $this->logs[] = $persisted;

        if ($persisted->idempotencyKey !== null && $persisted->idempotencyKey !== '') {
            $this->byIdempotencyKey[$persisted->idempotencyKey] = $persisted;
        }

        return $persisted;
    }

    /**
     * @return array<int, BenefitUsageLogDto>
     */
    public function all(): array
    {
        return $this->logs;
    }
}
