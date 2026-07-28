<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

class BillingAnomalyDetector
{
    /**
     * @param array<string, mixed> $snapshot
     * @param array<string, mixed> $projection
     * @return array<string, mixed>
     */
    public function detect(array $snapshot, array $projection): array
    {
        $committed = (string) ($snapshot['billing_result']['final_amount'] ?? $snapshot['final_amount'] ?? '0.00');
        $projected = (string) ($projection['summary_amount'] ?? $projection['final_amount'] ?? '0.00');
        $mismatches = [];

        if ($committed !== $projected) {
            $mismatches[] = 'summary_amount';
        }

        return [
            'status' => $mismatches === [] ? 'consistent' : 'anomaly_detected',
            'snapshot_id' => $snapshot['billing_snapshot_id'] ?? null,
            'mismatches' => $mismatches,
            'committed_snapshot_final_amount' => $committed,
            'projected_final_amount' => $projected,
            'supports_committed_snapshot_reporting' => true,
        ];
    }
}
