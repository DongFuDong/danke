<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Settlement\Domain\Events\RefundSucceededForSettlement;

class SettlementReversalGenerator
{
    /**
     * @param array<string, mixed> $settlementEntry
     * @return array<string, mixed>
     */
    public function generate(RefundSucceededForSettlement $event, array $settlementEntry): array
    {
        return [
            'entry_no' => sprintf('%s-RVS', (string) ($settlementEntry['entry_no'] ?? 'STE-PLACEHOLDER')),
            'entry_type' => 'refund_reversal',
            'status' => 'pending_reversal',
            'related_entry_no' => $settlementEntry['entry_no'] ?? null,
            'gross_amount' => number_format(-1 * abs((float) ($event->refundAmount)), 2, '.', ''),
            'platform_amount' => number_format(-1 * abs((float) ($settlementEntry['platform_amount'] ?? 0)), 2, '.', ''),
            'franchisee_amount' => number_format(-1 * abs((float) ($settlementEntry['franchisee_amount'] ?? 0)), 2, '.', ''),
            'agent_amount' => number_format(-1 * abs((float) ($settlementEntry['agent_amount'] ?? 0)), 2, '.', ''),
            'source_module' => 'refund',
            'source_type' => 'RefundSucceeded',
            'source_id' => $event->refundNo,
        ];
    }
}
