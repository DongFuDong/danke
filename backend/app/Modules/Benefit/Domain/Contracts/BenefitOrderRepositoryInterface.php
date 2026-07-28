<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\Contracts;

use App\Modules\Benefit\Domain\DTO\BenefitOrderDto;

interface BenefitOrderRepositoryInterface
{
    public function findByBenefitOrderNo(string $benefitOrderNo): ?BenefitOrderDto;

    public function create(BenefitOrderDto $order): BenefitOrderDto;
}
