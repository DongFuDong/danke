<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Domain\Contracts\RefundAmountCalculatorInterface;
use App\Modules\Billing\Domain\DTO\RefundAmountCalculationRequestDto;
use App\Modules\Billing\Domain\DTO\RefundAmountCalculationResultDto;

class PlaceholderRefundAmountCalculator implements RefundAmountCalculatorInterface
{
    public function calculate(RefundAmountCalculationRequestDto $request): RefundAmountCalculationResultDto
    {
        $requested = $this->normalizeAmount($request->requestedAmount);
        $paid = $this->normalizeAmount($request->paidAmount);
        $alreadyRefunded = $this->normalizeAmount($request->alreadyRefundedAmount);
        $maxRefundable = max(0, $this->toCents($paid) - $this->toCents($alreadyRefunded));
        $requestedCents = $this->toCents($requested);

        return new RefundAmountCalculationResultDto(
            requestedAmount: $requested,
            approvedAmount: $this->formatAmount(min($requestedCents, $maxRefundable)),
            maxRefundableAmount: $this->formatAmount($maxRefundable),
            exceedsLimit: $requestedCents > $maxRefundable,
            lines: $request->items,
            metadata: [
                'calculator' => self::class,
                'status' => 'placeholder',
            ],
        );
    }

    private function normalizeAmount(string $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    private function toCents(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function formatAmount(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
