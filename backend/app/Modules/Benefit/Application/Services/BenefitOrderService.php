<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Application\Services;

use App\Modules\Benefit\Domain\Contracts\BenefitOrderRepositoryInterface;
use App\Modules\Benefit\Domain\DTO\BenefitOrderDto;

class BenefitOrderService
{
    public function __construct(
        private readonly BenefitOrderRepositoryInterface $benefitOrderRepository,
    ) {
    }

    public function create(BenefitOrderDto $order): BenefitOrderDto
    {
        return $this->benefitOrderRepository->create($order);
    }

    public function findByOrderNo(string $benefitOrderNo): ?BenefitOrderDto
    {
        return $this->benefitOrderRepository->findByBenefitOrderNo($benefitOrderNo);
    }
}
