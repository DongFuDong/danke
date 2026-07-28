<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Application\Strategies\RefundPreviewBillingStrategy;
use App\Modules\Billing\Domain\Contracts\RefundAmountCalculatorInterface;
use App\Modules\Billing\Domain\DTO\RefundAmountCalculationRequestDto;
use App\Modules\Billing\Domain\DTO\RefundAmountCalculationResultDto;
use App\Modules\Billing\Domain\Objects\BillingContext;
use DateTimeImmutable;

class EngineRefundAmountCalculator implements RefundAmountCalculatorInterface
{
    public function __construct(
        private readonly BillingCenter $billingCenter,
    ) {
    }

    public function calculate(RefundAmountCalculationRequestDto $request): RefundAmountCalculationResultDto
    {
        $now = new DateTimeImmutable((string) ($request->metadata['at'] ?? 'now'));
        $result = $this->billingCenter->calculate(new BillingContext(
            scenario: RefundPreviewBillingStrategy::SCENARIO,
            startAt: $now,
            endAt: $now,
            requestedRefundAmount: $request->requestedAmount,
            paidAmount: $request->paidAmount,
            alreadyRefundedAmount: $request->alreadyRefundedAmount,
            metadata: $request->metadata,
        ));

        return new RefundAmountCalculationResultDto(
            requestedAmount: number_format((float) $request->requestedAmount, 2, '.', ''),
            approvedAmount: $result->refundPreviewAmount,
            maxRefundableAmount: (string) ($result->metadata['max_refundable_amount'] ?? $result->refundPreviewAmount),
            exceedsLimit: ((int) ($result->metadata['requested_amount_cents'] ?? 0)) > ((int) ($result->metadata['max_refundable_cents'] ?? 0)),
            lines: $request->items,
            metadata: [
                'calculator' => self::class,
                'billing_scenario' => $result->scenario,
            ] + $result->metadata,
        );
    }
}
