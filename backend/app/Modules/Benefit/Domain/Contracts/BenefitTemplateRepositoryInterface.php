<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\Contracts;

use App\Modules\Benefit\Domain\DTO\BenefitTemplateDto;

interface BenefitTemplateRepositoryInterface
{
    public function findByTemplateNo(string $templateNo): ?BenefitTemplateDto;

    public function create(BenefitTemplateDto $template): BenefitTemplateDto;
}
