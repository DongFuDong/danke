<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;
use DateTimeImmutable;

class BillingReplayService
{
    public const MODE_EXACT_SNAPSHOT_REPLAY = 'EXACT_SNAPSHOT_REPLAY';
    public const MODE_LATEST_RULE_SIMULATION = 'LATEST_RULE_SIMULATION';

    public function __construct(
        private readonly BillingCenter $billingCenter,
        private readonly BillingSnapshotService $billingSnapshotService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function replay(string $snapshotId, string $mode = self::MODE_EXACT_SNAPSHOT_REPLAY, ?PriceRuleAggregate $aggregate = null): array
    {
        $snapshot = $this->billingSnapshotService->find($snapshotId);
        if (! isset($snapshot['billing_result'])) {
            return [
                'mode' => $mode,
                'status' => 'snapshot_not_found',
                'snapshot' => $snapshot,
            ];
        }

        if ($mode === self::MODE_EXACT_SNAPSHOT_REPLAY) {
            return [
                'mode' => $mode,
                'status' => 'replayed',
                'snapshot' => $snapshot,
                'replayed_result' => $snapshot['billing_result'],
                'diff' => [],
            ];
        }

        $payload = (array) ($snapshot['payload'] ?? []);
        $replayed = $this->billingCenter->calculate(
            $this->buildContext(
                $payload,
                (string) ($snapshot['scenario'] ?? 'unknown'),
            ),
            $aggregate
        )->toArray();

        $oldFinal = (string) ($snapshot['billing_result']['final_amount'] ?? '0.00');
        $newFinal = (string) ($replayed['final_amount'] ?? '0.00');

        return [
            'mode' => $mode,
            'status' => 'simulated',
            'snapshot' => $snapshot,
            'replayed_result' => $replayed,
            'diff' => [
                'final_amount' => [
                    'committed_snapshot' => $oldFinal,
                    'latest_rule_simulation' => $newFinal,
                    'changed' => $oldFinal !== $newFinal,
                ],
            ],
            'truth_unchanged' => true,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function buildContext(array $payload, string $scenario): BillingContext
    {
        $startAt = new DateTimeImmutable((string) ($payload['start_at'] ?? 'now'));
        $endAt = new DateTimeImmutable((string) ($payload['end_at'] ?? $startAt->format('Y-m-d H:i:s')));

        return new BillingContext(
            scenario: $scenario,
            startAt: $startAt,
            endAt: $endAt,
            storeId: isset($payload['store_id']) ? (int) $payload['store_id'] : null,
            categoryId: isset($payload['category_id']) ? (int) $payload['category_id'] : null,
            roomId: isset($payload['room_id']) ? (int) $payload['room_id'] : null,
            businessType: (string) ($payload['business_type'] ?? 'general'),
            selectedPackageId: isset($payload['selected_package_id']) ? (int) $payload['selected_package_id'] : null,
            freeDurationSeconds: (int) ($payload['free_duration_seconds'] ?? 0),
            waivedByMemberCard: (bool) ($payload['waived_by_member_card'] ?? false),
            adminStart: (bool) ($payload['admin_start'] ?? false),
            minimumBillingUnitSeconds: (int) ($payload['minimum_billing_unit_seconds'] ?? 1),
            roundingMode: (string) ($payload['rounding_mode'] ?? 'half_up'),
            displayUnit: (string) ($payload['display_unit'] ?? 'minute'),
            requestedRefundAmount: isset($payload['requested_refund_amount']) ? (string) $payload['requested_refund_amount'] : null,
            paidAmount: (string) ($payload['paid_amount'] ?? '0.00'),
            alreadyRefundedAmount: (string) ($payload['already_refunded_amount'] ?? '0.00'),
            currency: (string) ($payload['currency'] ?? 'CNY'),
            selectedDiscountAssets: array_values((array) ($payload['selected_discount_assets'] ?? [])),
            discountBreakdown: array_values((array) ($payload['discount_breakdown'] ?? [])),
            metadata: $payload,
        );
    }
}
