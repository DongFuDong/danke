<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\DTO;

use App\Modules\Benefit\Domain\Enums\BenefitActionType;
use DateTimeImmutable;

final readonly class BenefitUsageLogDto
{
    public function __construct(
        public ?int $id,
        public string $usageNo,
        public int $memberBenefitId,
        public string $benefitNo,
        public ?int $templateId,
        public int $userId,
        public BenefitActionType $actionType,
        public int $quantity,
        public int $beforeBalance,
        public int $afterBalance,
        public string $sourceModule,
        public string $sourceType,
        public string|int|null $sourceId = null,
        public ?string $sourceNo = null,
        public ?string $idempotencyKey = null,
        public ?string $operatorType = null,
        public ?int $operatorId = null,
        public ?string $remark = null,
        public ?DateTimeImmutable $occurredAt = null,
    ) {
    }
}
