<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

class MonetaryBreakdownAssembler
{
    /**
     * @param array<string, mixed> $deduction
     * @param array<string, mixed> $allocation
     * @param array<string, mixed> $settlementImpact
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    public function assemble(
        string $surface,
        array $deduction = [],
        array $allocation = [],
        array $settlementImpact = [],
        array $metadata = [],
    ): array {
        return [
            'surface' => $surface,
            'deduction' => $deduction,
            'allocation' => $allocation,
            'settlement_impact' => $settlementImpact,
            'monetary_breakdown' => [
                'deduction' => $deduction,
                'allocation' => $allocation,
                'settlement_impact' => $settlementImpact,
            ],
            'metadata' => $metadata,
        ];
    }
}
