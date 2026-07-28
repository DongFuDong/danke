<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Application\Services;

use App\Modules\Benefit\Domain\Contracts\BenefitTemplateRepositoryInterface;
use App\Modules\Benefit\Domain\DTO\BenefitTemplateDto;

class BenefitTemplateService
{
    public function __construct(
        private readonly BenefitTemplateRepositoryInterface $benefitTemplateRepository,
    ) {
    }

    public function create(BenefitTemplateDto $template): BenefitTemplateDto
    {
        return $this->benefitTemplateRepository->create($template);
    }

    public function findByTemplateNo(string $templateNo): ?BenefitTemplateDto
    {
        return $this->benefitTemplateRepository->findByTemplateNo($templateNo);
    }

    public function reserveStock(string $templateNo, int $quantity = 1): void
    {
        // Placeholder for B-stage stock reservation orchestration.
    }

    public function assertClaimLimit(string $templateNo, int $userId): void
    {
        // Placeholder for B-stage per-user claim limit checks.
    }
}
