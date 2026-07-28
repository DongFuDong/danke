<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Benefit\Application\Services;

use App\Modules\Benefit\Domain\Contracts\MemberBenefitRepositoryInterface;
use App\Modules\Benefit\Domain\DTO\MemberBenefitDto;

class InMemoryMemberBenefitRepository implements MemberBenefitRepositoryInterface
{
    /**
     * @var array<string, MemberBenefitDto>
     */
    private array $benefits = [];

    private int $nextId = 1;

    public function findByBenefitNo(string $benefitNo): ?MemberBenefitDto
    {
        return $this->benefits[$benefitNo] ?? null;
    }

    public function create(MemberBenefitDto $memberBenefit): MemberBenefitDto
    {
        $persisted = new MemberBenefitDto(
            id: $this->nextId++,
            benefitNo: $memberBenefit->benefitNo,
            templateId: $memberBenefit->templateId,
            userId: $memberBenefit->userId,
            benefitType: $memberBenefit->benefitType,
            name: $memberBenefit->name,
            status: $memberBenefit->status,
            totalQuantity: $memberBenefit->totalQuantity,
            remainingQuantity: $memberBenefit->remainingQuantity,
            validFrom: $memberBenefit->validFrom,
            validUntil: $memberBenefit->validUntil,
            sourceOrderNo: $memberBenefit->sourceOrderNo,
            sourceType: $memberBenefit->sourceType,
            sourceId: $memberBenefit->sourceId,
            sourceNo: $memberBenefit->sourceNo,
            franchiseeId: $memberBenefit->franchiseeId,
            storeId: $memberBenefit->storeId,
            thirdChannelType: $memberBenefit->thirdChannelType,
            thirdVoucherCode: $memberBenefit->thirdVoucherCode,
            thirdVerifyId: $memberBenefit->thirdVerifyId,
            thirdPayload: $memberBenefit->thirdPayload,
            ruleSnapshot: $memberBenefit->ruleSnapshot,
            legacyCardId: $memberBenefit->legacyCardId,
        );

        $this->benefits[$persisted->benefitNo] = $persisted;

        return $persisted;
    }

    public function update(MemberBenefitDto $memberBenefit): MemberBenefitDto
    {
        $this->benefits[$memberBenefit->benefitNo] = $memberBenefit;

        return $memberBenefit;
    }
}
