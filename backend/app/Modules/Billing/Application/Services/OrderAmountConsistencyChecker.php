<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\OrderCenter\Domain\Entities\OrderAmountSnapshot;

class OrderAmountConsistencyChecker
{
    /**
     * @param list<OrderAmountSnapshot> $renewalSnapshots
     * @return array<string, mixed>
     */
    public function check(
        OrderAmountSnapshot $mainSnapshot,
        array $renewalSnapshots = [],
        ?string $expectedSummaryAmount = null,
    ): array {
        $projected = (new OrderAmountSummaryProjector())->project($mainSnapshot, $renewalSnapshots);
        $expectedSummaryAmount ??= (string) $mainSnapshot->summaryAmount;

        return [
            'module' => 'Billing',
            'action' => 'check_order_amount_consistency',
            'status' => $projected['summary_amount'] === $expectedSummaryAmount ? 'matched' : 'mismatch',
            'expected_summary_amount' => $expectedSummaryAmount,
            'projected_summary_amount' => $projected['summary_amount'],
            'supports_reconcile_reuse' => true,
            'mismatches' => $projected['summary_amount'] === $expectedSummaryAmount
                ? []
                : ['summary_amount'],
        ];
    }
}
