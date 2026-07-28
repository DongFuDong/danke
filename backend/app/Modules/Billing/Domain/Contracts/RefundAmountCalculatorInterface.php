<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Contracts;

use App\Modules\Billing\Domain\DTO\RefundAmountCalculationRequestDto;
use App\Modules\Billing\Domain\DTO\RefundAmountCalculationResultDto;

interface RefundAmountCalculatorInterface
{
    public function calculate(RefundAmountCalculationRequestDto $request): RefundAmountCalculationResultDto;
}
