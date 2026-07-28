<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Domain\DTO\BillingAuditExplanationDTO;

class BillingAuditExplanationService
{
    /**
     * @param array<string, mixed> $snapshot
     * @param array<string, mixed> $replayResult
     */
    public function explain(array $snapshot, array $replayResult = []): BillingAuditExplanationDTO
    {
        $mode = (string) ($replayResult['mode'] ?? BillingReplayService::MODE_EXACT_SNAPSHOT_REPLAY);
        $summary = $mode === BillingReplayService::MODE_LATEST_RULE_SIMULATION
            ? 'Latest rule simulation generated a diff and preserved committed truth.'
            : 'Committed billing snapshot replayed exactly for audit reuse.';

        return new BillingAuditExplanationDTO(
            mode: $mode,
            summary: $summary,
            explanationLines: [
                'Scenario: ' . (string) ($snapshot['scenario'] ?? 'unknown'),
                'Quote token: ' . (string) ($snapshot['quote_token'] ?? 'n/a'),
                'Version fingerprint: ' . (string) ($snapshot['version_fingerprint'] ?? 'n/a'),
                'Committed snapshot remains the source of truth for reports.',
            ],
            priceBreakdown: (array) ($snapshot['price_breakdown'] ?? []),
            metadata: [
                'supports_audit_explanation' => true,
                'diff' => $replayResult['diff'] ?? [],
            ],
        );
    }
}
