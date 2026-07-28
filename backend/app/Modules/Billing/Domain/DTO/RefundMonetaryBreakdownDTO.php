<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\DTO;

final readonly class RefundMonetaryBreakdownDTO
{
    /**
     * @param array<string, mixed> $orderSnapshot
     * @param array<string, mixed> $paidComposition
     * @param array<string, mixed> $refundedComposition
     * @param array<string, mixed> $deductionRule
     * @param array<string, mixed> $settlementImpact
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public array $orderSnapshot = [],
        public array $paidComposition = [],
        public array $refundedComposition = [],
        public array $deductionRule = [],
        public array $settlementImpact = [],
        public array $metadata = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'order_snapshot' => $this->orderSnapshot,
            'paid_composition' => $this->paidComposition,
            'refunded_composition' => $this->refundedComposition,
            'deduction_rule' => $this->deductionRule,
            'settlement_impact' => $this->settlementImpact,
            'metadata' => $this->metadata,
        ];
    }
}
