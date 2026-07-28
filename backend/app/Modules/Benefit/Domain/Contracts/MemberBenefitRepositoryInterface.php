<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\Contracts;

use App\Modules\Benefit\Domain\DTO\MemberBenefitDto;

interface MemberBenefitRepositoryInterface
{
    public function findByBenefitNo(string $benefitNo): ?MemberBenefitDto;

    public function create(MemberBenefitDto $memberBenefit): MemberBenefitDto;

    public function update(MemberBenefitDto $memberBenefit): MemberBenefitDto;
}
