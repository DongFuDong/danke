<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\DTO;

use App\Modules\Benefit\Domain\Enums\BenefitType;
use App\Modules\Benefit\Domain\Enums\MemberBenefitStatus;
use DateTimeImmutable;

final readonly class MemberBenefitDto
{
    /**
     * @param array<string, mixed> $thirdPayload
     * @param array<string, mixed> $ruleSnapshot
     */
    public function __construct(
        public ?int $id,
        public string $benefitNo,
        public ?int $templateId,
        public int $userId,
        public BenefitType $benefitType,
        public string $name,
        public MemberBenefitStatus $status = MemberBenefitStatus::ACTIVE,
        public int $totalQuantity = 1,
        public int $remainingQuantity = 1,
        public ?DateTimeImmutable $validFrom = null,
        public ?DateTimeImmutable $validUntil = null,
        public ?string $sourceOrderNo = null,
        public ?string $sourceType = null,
        public ?string $sourceId = null,
        public ?string $sourceNo = null,
        public int $franchiseeId = 0,
        public ?int $storeId = null,
        public ?string $thirdChannelType = null,
        public ?string $thirdVoucherCode = null,
        public ?string $thirdVerifyId = null,
        public array $thirdPayload = [],
        public array $ruleSnapshot = [],
        public ?int $legacyCardId = null,
    ) {
    }
}
