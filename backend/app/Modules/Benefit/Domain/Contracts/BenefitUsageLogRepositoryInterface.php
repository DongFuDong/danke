<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\Contracts;

use App\Modules\Benefit\Domain\DTO\BenefitUsageLogDto;

interface BenefitUsageLogRepositoryInterface
{
    public function findByIdempotencyKey(?string $idempotencyKey): ?BenefitUsageLogDto;

    public function create(BenefitUsageLogDto $log): BenefitUsageLogDto;
}
