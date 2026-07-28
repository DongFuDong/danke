<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\DTO;

use App\Modules\Benefit\Domain\Enums\BenefitTemplateStatus;
use App\Modules\Benefit\Domain\Enums\BenefitType;
use DateTimeImmutable;

final readonly class BenefitTemplateDto
{
    /**
     * @param array<string, mixed> $ruleSnapshot
     */
    public function __construct(
        public ?int $id,
        public string $templateNo,
        public BenefitType $benefitType,
        public string $name,
        public BenefitTemplateStatus $status = BenefitTemplateStatus::DRAFT,
        public array $ruleSnapshot = [],
        public ?DateTimeImmutable $validFrom = null,
        public ?DateTimeImmutable $validUntil = null,
        public ?int $legacyCardId = null,
    ) {
    }
}
