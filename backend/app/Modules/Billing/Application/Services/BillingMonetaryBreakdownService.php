<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

class BillingMonetaryBreakdownService
{
    public function __construct(
        private readonly MonetaryBreakdownAssembler $monetaryBreakdownAssembler,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function order(string $orderNo): array
    {
        return $this->monetaryBreakdownAssembler->assemble(
            surface: 'order_monetary_breakdown',
            deduction: ['order_no' => $orderNo],
            allocation: ['status' => 'placeholder'],
            settlementImpact: ['status' => 'placeholder'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function renewal(string $renewalNo): array
    {
        return $this->monetaryBreakdownAssembler->assemble(
            surface: 'renewal_monetary_breakdown',
            deduction: ['renewal_no' => $renewalNo],
            allocation: ['status' => 'placeholder'],
            settlementImpact: ['status' => 'placeholder'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function refund(string $refundNo): array
    {
        return $this->monetaryBreakdownAssembler->assemble(
            surface: 'refund_monetary_breakdown',
            deduction: ['refund_no' => $refundNo],
            allocation: ['status' => 'placeholder'],
            settlementImpact: ['status' => 'placeholder'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function settlement(string $entryNo): array
    {
        return $this->monetaryBreakdownAssembler->assemble(
            surface: 'settlement_monetary_breakdown',
            deduction: ['entry_no' => $entryNo],
            allocation: ['status' => 'placeholder'],
            settlementImpact: ['status' => 'placeholder'],
        );
    }
}
