<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Billing\Application\Services;

use App\Modules\Billing\Application\Services\OrderAmountSnapshotPersistenceService;
use App\Modules\Billing\Application\Services\BillingSnapshotService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BillingSnapshotServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('order_operation_logs');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('order_state_logs');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('billing_details');
        Schema::dropIfExists('billing_anomaly_records');
        Schema::dropIfExists('billing_replay_runs');
        Schema::dropIfExists('billing_snapshots');
        Schema::dropIfExists('price_time_ranges');
        Schema::dropIfExists('billing_rules');
        Schema::dropIfExists('order_amount_snapshots');
        Schema::dropIfExists('migrations');
        Schema::enableForeignKeyConstraints();

        Artisan::call('migrate:install');
        Artisan::call('migrate', [
            '--path' => 'database/migrations/billing',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/order',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_preview_snapshot_persists_snapshot_and_detail_rows(): void
    {
        $service = new BillingSnapshotService();

        $snapshot = $service->capturePreviewSnapshot(
            scenario: 'start_order',
            billingResult: [
                'original_amount' => '66.00',
                'payable_amount' => '66.00',
                'final_amount' => '66.00',
                'matched_rule_scope' => 'store',
                'matched_rule_no' => 'RULE-SNAPSHOT-001',
                'breakdown' => [
                    [
                        'code' => 'time_slice',
                        'label' => '00:00-23:59',
                        'amount' => '66.00',
                        'duration_seconds' => 7200,
                        'start_at' => '2030-06-08T10:00:00+08:00',
                        'end_at' => '2030-06-08T12:00:00+08:00',
                        'metadata' => ['detail_type' => 'time_slice'],
                    ],
                ],
            ],
            payload: [
                'store_id' => 9,
                'room_id' => 301,
            ],
            versionFingerprint: 'vf-preview-001',
            quoteToken: 'qt-preview-001',
        );

        $this->assertIsInt($snapshot['billing_snapshot_db_id']);
        $this->assertDatabaseHas('billing_snapshots', [
            'id' => $snapshot['billing_snapshot_db_id'],
            'billing_snapshot_no' => $snapshot['billing_snapshot_id'],
            'scenario' => 'start_order',
        ]);
        $this->assertDatabaseHas('billing_details', [
            'billing_snapshot_id' => $snapshot['billing_snapshot_id'],
            'code' => 'time_slice',
            'detail_type' => 'time_slice',
        ]);
    }

    public function test_settlement_snapshot_persists_order_no_and_round_trips_db_id(): void
    {
        $service = new BillingSnapshotService();

        $snapshot = $service->captureSettlementSnapshot(
            scenario: 'order_finish_settlement',
            billingResult: [
                'original_amount' => '88.00',
                'payable_amount' => '88.00',
                'final_amount' => '88.00',
                'matched_rule_scope' => 'store',
                'matched_rule_no' => 'RULE-SNAPSHOT-002',
                'breakdown' => [
                    [
                        'code' => 'package_price',
                        'label' => 'Night Package',
                        'amount' => '88.00',
                        'duration_seconds' => 10800,
                        'metadata' => ['detail_type' => 'package_block'],
                    ],
                ],
            ],
            orderNo: 'ORD-SNAPSHOT-001',
            payload: [
                'start_at' => '2030-06-08 18:00:00',
                'end_at' => '2030-06-08 21:00:00',
            ],
            versionFingerprint: 'vf-settlement-001',
            sourceQuoteToken: 'qt-settlement-001',
        );

        $loaded = $service->find($snapshot['billing_snapshot_id']);

        $this->assertSame('ORD-SNAPSHOT-001', $loaded['order_no']);
        $this->assertSame($snapshot['billing_snapshot_db_id'], $loaded['billing_snapshot_db_id']);
        $this->assertSame('settlement', $loaded['snapshot_type']);
        $this->assertDatabaseHas('billing_snapshots', [
            'billing_snapshot_no' => $snapshot['billing_snapshot_id'],
            'order_no' => 'ORD-SNAPSHOT-001',
        ]);
    }

    public function test_order_amount_snapshot_persistence_uses_real_billing_snapshot_db_id(): void
    {
        $service = new BillingSnapshotService();
        $persistence = new OrderAmountSnapshotPersistenceService();

        $snapshot = $service->capturePreviewSnapshot(
            scenario: 'start_order',
            billingResult: [
                'original_amount' => '50.00',
                'payable_amount' => '50.00',
                'final_amount' => '50.00',
                'breakdown' => [],
            ],
            payload: [],
        );

        $persistence->persist(
            orderNo: 'ORD-OAS-001',
            snapshot: [
                'billing_snapshot_db_id' => $snapshot['billing_snapshot_db_id'],
                'original_amount' => '50.00',
                'payable_amount' => '50.00',
                'paid_amount' => '0.00',
                'final_amount' => '50.00',
                'summary_amount' => '50.00',
                'currency' => 'CNY',
                'breakdown' => [],
            ],
            sourceBillingSnapshotId: $snapshot['billing_snapshot_id'],
        );

        $this->assertDatabaseHas('order_amount_snapshots', [
            'order_no' => 'ORD-OAS-001',
            'source_billing_snapshot_id' => $snapshot['billing_snapshot_db_id'],
        ]);
    }
}
