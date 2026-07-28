<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\Contracts;

use App\Modules\Benefit\Domain\DTO\BenefitUseRequestDto;
use App\Modules\Benefit\Domain\DTO\BenefitUsageLogDto;
use App\Modules\Benefit\Domain\DTO\BenefitTemplateDto;
use App\Modules\Benefit\Domain\DTO\MemberBenefitDto;

interface BenefitProviderInterface
{
    public function grant(BenefitTemplateDto $template, int $userId, array $context = []): MemberBenefitDto;

    public function use(MemberBenefitDto $memberBenefit, BenefitUseRequestDto $request): BenefitUsageLogDto;
}
