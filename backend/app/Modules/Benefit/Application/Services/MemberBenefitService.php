<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Application\Services;

use App\Modules\Benefit\Domain\Contracts\MemberBenefitRepositoryInterface;
use App\Modules\Benefit\Domain\DTO\MemberBenefitDto;

class MemberBenefitService
{
    public function __construct(
        private readonly MemberBenefitRepositoryInterface $memberBenefitRepository,
    ) {
    }

    public function grant(MemberBenefitDto $memberBenefit): MemberBenefitDto
    {
        return $this->memberBenefitRepository->create($memberBenefit);
    }

    public function findByBenefitNo(string $benefitNo): ?MemberBenefitDto
    {
        return $this->memberBenefitRepository->findByBenefitNo($benefitNo);
    }

    public function updateSnapshot(MemberBenefitDto $memberBenefit): MemberBenefitDto
    {
        return $this->memberBenefitRepository->update($memberBenefit);
    }
}
