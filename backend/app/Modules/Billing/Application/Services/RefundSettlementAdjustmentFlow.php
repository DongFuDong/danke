<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

class RefundSettlementAdjustmentFlow
{
    /**
     * @param array<string, mixed> $refundContext
     * @return array<string, mixed>
     */
    public function handle(array $refundContext): array
    {
        $posted = (bool) ($refundContext['settlement_posted'] ?? false);

        return [
            'path' => $posted ? 'posted_reversal' : 'pending_reduction',
            'status' => 'placeholder',
            'message' => $posted
                ? 'Settled refund skeleton will generate posted settlement reversal.'
                : 'Unposted refund skeleton will reduce pending profit sharing before posting.',
        ];
    }
}
