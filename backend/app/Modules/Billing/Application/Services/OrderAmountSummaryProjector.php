<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\OrderCenter\Domain\Entities\OrderAmountSnapshot;
use App\Shared\ValueObjects\Money;

class OrderAmountSummaryProjector
{
    /**
     * @param list<OrderAmountSnapshot> $renewalSnapshots
     * @return array<string, mixed>
     */
    public function project(
        OrderAmountSnapshot $mainSnapshot,
        array $renewalSnapshots = [],
    ): array {
        $currency = $mainSnapshot->currency ?? 'CNY';
        $summary = Money::fromDecimal((string) $mainSnapshot->finalAmount, $currency);
        $paid = Money::fromDecimal((string) $mainSnapshot->paidAmount, $currency);
        $refund = Money::fromDecimal((string) $mainSnapshot->refundAmount, $currency);

        foreach ($renewalSnapshots as $renewalSnapshot) {
            $summary = $summary->add(Money::fromDecimal((string) $renewalSnapshot->finalAmount, $currency));
            $paid = $paid->add(Money::fromDecimal((string) $renewalSnapshot->paidAmount, $currency));
            $refund = $refund->add(Money::fromDecimal((string) $renewalSnapshot->refundAmount, $currency));
        }

        return [
            'snapshot_type' => 'summary_amount',
            'currency' => $currency,
            'main_order_amount' => (string) $mainSnapshot->finalAmount,
            'renewal_count' => count($renewalSnapshots),
            'summary_amount' => $summary->toDecimalString(),
            'paid_amount' => $paid->toDecimalString(),
            'refund_amount' => $refund->toDecimalString(),
            'supports_main_order_and_renewals' => true,
        ];
    }
}
