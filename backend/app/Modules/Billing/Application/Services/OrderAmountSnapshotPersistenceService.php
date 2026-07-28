<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;

class OrderAmountSnapshotPersistenceService
{
    /**
     * @param array<string, mixed> $snapshot
     */
    public function persist(
        string $orderNo,
        array $snapshot,
        string $snapshotType = 'main_order',
        ?string $sourceBillingSnapshotId = null,
        array $meta = [],
    ): void {
        if (! $this->usesDatabase()) {
            return;
        }

        $snapshotNo = sprintf(
            'OAS-%s-%s',
            $orderNo,
            strtoupper(substr(hash('sha1', $snapshotType . '|' . ($sourceBillingSnapshotId ?? uniqid('', true))), 0, 10))
        );

        DB::table('order_amount_snapshots')->updateOrInsert(
            [
                'order_no' => $orderNo,
                'snapshot_type' => $snapshotType,
            ],
            [
                'snapshot_no' => $snapshotNo,
                'source_billing_snapshot_id' => $this->resolveBillingSnapshotDbId($snapshot, $sourceBillingSnapshotId),
                'currency' => (string) ($snapshot['currency'] ?? 'CNY'),
                'list_price_amount' => number_format((float) ($snapshot['list_price_amount'] ?? $snapshot['original_amount'] ?? 0), 2, '.', ''),
                'original_amount' => number_format((float) ($snapshot['original_amount'] ?? 0), 2, '.', ''),
                'discount_amount' => number_format((float) ($snapshot['discount_amount'] ?? 0), 2, '.', ''),
                'coupon_amount' => number_format((float) ($snapshot['coupon_amount'] ?? 0), 2, '.', ''),
                'benefit_writeoff_amount' => number_format((float) ($snapshot['benefit_writeoff_amount'] ?? 0), 2, '.', ''),
                'free_duration_deduct_amount' => number_format((float) ($snapshot['free_duration_deduct_amount'] ?? 0), 2, '.', ''),
                'coupon_deduct_amount' => number_format((float) ($snapshot['coupon_deduct_amount'] ?? 0), 2, '.', ''),
                'gift_balance_paid_amount' => number_format((float) ($snapshot['gift_balance_paid_amount'] ?? 0), 2, '.', ''),
                'principal_balance_paid_amount' => number_format((float) ($snapshot['principal_balance_paid_amount'] ?? 0), 2, '.', ''),
                'principal_balance_refunded_amount' => number_format((float) ($snapshot['principal_balance_refunded_amount'] ?? 0), 2, '.', ''),
                'gift_balance_refunded_amount' => number_format((float) ($snapshot['gift_balance_refunded_amount'] ?? 0), 2, '.', ''),
                'settlement_base_amount' => number_format((float) ($snapshot['settlement_base_amount'] ?? $snapshot['final_amount'] ?? 0), 2, '.', ''),
                'wallet_principal_amount' => number_format((float) ($snapshot['wallet_principal_amount'] ?? 0), 2, '.', ''),
                'wallet_gift_amount' => number_format((float) ($snapshot['wallet_gift_amount'] ?? 0), 2, '.', ''),
                'channel_paid_amount' => number_format((float) ($snapshot['channel_paid_amount'] ?? $snapshot['paid_amount'] ?? 0), 2, '.', ''),
                'payable_amount' => number_format((float) ($snapshot['payable_amount'] ?? 0), 2, '.', ''),
                'paid_amount' => number_format((float) ($snapshot['paid_amount'] ?? 0), 2, '.', ''),
                'refund_amount' => number_format((float) ($snapshot['refund_amount'] ?? 0), 2, '.', ''),
                'final_amount' => number_format((float) ($snapshot['final_amount'] ?? 0), 2, '.', ''),
                'summary_amount' => number_format((float) ($snapshot['summary_amount'] ?? $snapshot['final_amount'] ?? 0), 2, '.', ''),
                'source_module' => 'billing',
                'reconcile_status' => 'pending',
                'meta' => json_encode([
                    'breakdown' => $snapshot['breakdown'] ?? [],
                ] + $meta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'captured_at' => now(),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    private function usesDatabase(): bool
    {
        $container = Container::getInstance();

        return $container instanceof Container
            && $container->bound('db')
            && DB::getSchemaBuilder()->hasTable('order_amount_snapshots');
    }

    /**
     * @param array<string, mixed> $snapshot
     */
    private function resolveBillingSnapshotDbId(array $snapshot, ?string $billingSnapshotId): ?int
    {
        $embedded = $snapshot['billing_snapshot_db_id'] ?? $snapshot['source_billing_snapshot_db_id'] ?? null;
        if (is_numeric($embedded)) {
            return (int) $embedded;
        }

        if ($billingSnapshotId === null) {
            return null;
        }

        $resolved = DB::table('billing_snapshots')
            ->where('billing_snapshot_no', $billingSnapshotId)
            ->value('id');

        return $resolved !== null ? (int) $resolved : null;
    }
}
