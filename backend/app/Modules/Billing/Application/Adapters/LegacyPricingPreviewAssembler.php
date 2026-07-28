<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Adapters;

use App\Modules\Billing\Domain\Objects\BillingBreakdownItem;
use App\Modules\Billing\Domain\Objects\BillingResult;

class LegacyPricingPreviewAssembler
{
    /**
     * @return array<string, mixed>
     */
    public function assemble(BillingResult $result): array
    {
        return [
            'price' => $result->finalAmount,
            'amount' => $result->finalAmount,
            'original_amount' => $result->originalAmount,
            'deposit' => $result->deposit['deposit_amount'] ?? '0.00',
            'deposit_mode' => $result->deposit['deposit_mode'] ?? 'not_configured',
            'minute' => $result->displayDurationMinutes,
            'billable_second' => $result->billedDurationSeconds,
            'free_second' => $result->freeDurationSeconds,
            'rule_scope' => $result->matchedRuleScope,
            'rule_no' => $result->matchedRuleNo,
            'package_price_id' => $result->selectedPackageId,
            'breakdown' => array_map(
                static fn (BillingBreakdownItem $item): array => $item->toArray(),
                $result->breakdownItems
            ),
            'metadata' => $result->metadata,
        ];
    }
}
