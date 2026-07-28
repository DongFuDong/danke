<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;

class HistoricalOrderRecalculationService
{
    public function __construct(
        private readonly BillingReplayService $billingReplayService,
        private readonly BillingAuditExplanationService $billingAuditExplanationService,
        private readonly BillingSnapshotService $billingSnapshotService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function recalculate(
        string $snapshotId,
        string $mode = BillingReplayService::MODE_EXACT_SNAPSHOT_REPLAY,
        ?PriceRuleAggregate $aggregate = null,
    ): array {
        $replay = $this->billingReplayService->replay($snapshotId, $mode, $aggregate);
        $snapshot = $this->billingSnapshotService->find($snapshotId);

        return [
            'action' => 'historical_order_recalculate',
            'mode' => $mode,
            'status' => $replay['status'] ?? 'placeholder',
            'snapshot' => $snapshot,
            'replay' => $replay,
            'audit_explanation' => $this->billingAuditExplanationService->explain($snapshot, $replay)->toArray(),
        ];
    }
}
