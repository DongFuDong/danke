<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\DTO;

use DateTimeImmutable;

final readonly class BenefitUseRequestDto
{
    public function __construct(
        public string $usageNo,
        public string $benefitNo,
        public int $quantity,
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
