<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Order;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Modules\Payment\PaymentFeatureTestCase;

class AdminOrderDetailApiTest extends PaymentFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('device_status_logs');
        Schema::dropIfExists('device_binds');
        Schema::dropIfExists('device_protocols');
        Schema::dropIfExists('device_health_daily_stats');
        Schema::dropIfExists('device_health_hourly_stats');
        Schema::dropIfExists('device_reconciliation_items');
        Schema::dropIfExists('device_reconciliation_runs');
        Schema::dropIfExists('device_diagnostic_cases');
        Schema::dropIfExists('device_alert_work_items');
        Schema::dropIfExists('device_access_records');
        Schema::dropIfExists('device_media_records');
        Schema::dropIfExists('device_monitor_streams');
        Schema::dropIfExists('device_operation_logs');
        Schema::dropIfExists('device_logs');
        Schema::dropIfExists('device_state_snapshots');
        Schema::dropIfExists('command_correlations');
        Schema::dropIfExists('billing_details');
        Schema::dropIfExists('price_time_ranges');
        Schema::dropIfExists('billing_rules');
        Schema::dropIfExists('billing_replay_runs');
        Schema::dropIfExists('billing_anomaly_records');
        Schema::dropIfExists('billing_snapshots');
        Schema::dropIfExists('devices');
        Schema::dropIfExists('device_alerts');
        Schema::dropIfExists('device_receipts');
        Schema::dropIfExists('device_command_logs');
        Schema::dropIfExists('device_commands');
        Schema::enableForeignKeyConstraints();

        Artisan::call('migrate', [
            '--path' => 'database/migrations/device',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/billing',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_admin_order_detail_returns_360_aggregate_structure(): void
    {
        $prepared = $this->createPaidOrder('admin-order-detail-001');
        $orderNo = $prepared['order_no'];

        $refundCreate = $this->postJson('/api/admin/orders/' . $orderNo . '/refunds', [
            'amount' => '66.00',
            'reason' => 'device_failure',
            'idempotency_key' => 'admin-order-detail-refund-001',
            'operator_id' => 9001,
        ]);
        $refundCreate->assertCreated();

        $this->seedDeviceRecords($orderNo);
        $this->seedBillingRecords($orderNo);

        $this->postJson('/api/admin/orders/' . $orderNo . '/exception-marks', [
            'tag' => 'device_offline',
            'reason' => 'room gateway stopped responding',
            'note' => 'Escalated to ops',
            'operator_id' => 9001,
        ])->assertCreated();

        $response = $this->getJson('/api/admin/orders/' . $orderNo);

        $response
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.detail.basic_info.order_no', $orderNo)
            ->assertJsonPath('data.detail.amount_info.refund_amount', '66.00')
            ->assertJsonPath('data.detail.payment_transactions.0.status', 'SUCCEEDED')
            ->assertJsonPath('data.detail.refund_transactions.0.status', 'PENDING')
            ->assertJsonPath('data.detail.device_commands.0.command_no', 'CMD-DETAIL-001')
            ->assertJsonPath('data.detail.device_commands.0.alerts.0.alert_type', 'device_offline')
            ->assertJsonPath('data.detail.billing_snapshot.created.billing_snapshot_id', 'BS-DETAIL-CREATED-001')
            ->assertJsonPath('data.detail.billing_breakdown.surface', 'order_monetary_breakdown')
            ->assertJsonPath('data.detail.exception_records.manual_marks.0.tag', 'device_offline')
            ->assertJsonPath('data.detail.exception_records.billing_anomalies.0.anomaly_no', 'BAN-001')
            ->assertJsonPath('data.detail.exception_records.device_exceptions.0.command_no', 'CMD-DETAIL-001')
            ->assertJsonPath('data.detail.operation_logs.1.operation_type', 'request_refund_admin')
            ->assertJsonPath('data.detail.available_actions.0', 'mark_exception');
    }

    public function test_admin_can_mark_order_exception_without_forcing_main_status_change(): void
    {
        $prepared = $this->createPaidOrder('admin-order-exception-001');
        $orderNo = $prepared['order_no'];

        $response = $this->postJson('/api/admin/orders/' . $orderNo . '/exception-marks', [
            'tag' => 'billing_mismatch',
            'reason' => 'manual review required',
            'note' => 'Need finance follow-up',
            'operator_id' => 9002,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.manual_mark.tag', 'billing_mismatch')
            ->assertJsonPath('data.order_operation_log.operation_type', 'mark_exception_admin');

        $this->assertDatabaseHas('orders', [
            'order_no' => $orderNo,
            'status' => 'PAID',
        ]);
        $this->assertDatabaseHas('order_operation_logs', [
            'order_no' => $orderNo,
            'operation_type' => 'mark_exception_admin',
        ]);

        $detail = $this->getJson('/api/admin/orders/' . $orderNo);
        $detail
            ->assertOk()
            ->assertJsonPath('data.detail.exception_records.manual_marks.0.tag', 'billing_mismatch')
            ->assertJsonPath('data.detail.basic_info.status', 'PAID');
    }

    private function seedDeviceRecords(string $orderNo): void
    {
        DB::table('devices')->insert([
            'id' => 501,
            'device_no' => 'DEV-501',
            'store_id' => 9,
            'name' => 'Room Door Controller',
            'device_kind' => 'door',
            'device_type' => 'door_controller',
            'device_type_code' => 'door.controller',
            'status' => 'active',
            'online_status' => 'offline',
            'gateway_type_code' => 'mqtt',
            'protocol_profile_code' => 'default',
            'created_at' => '2030-06-10 10:00:00',
            'updated_at' => '2030-06-10 10:00:00',
        ]);

        DB::table('device_commands')->insert([
            'id' => 601,
            'command_no' => 'CMD-DETAIL-001',
            'command_type' => 'open_door',
            'gateway_code' => 'mqtt',
            'request_source' => 'order_start',
            'status' => 'FAILED',
            'device_id' => 501,
            'store_id' => 9,
            'room_id' => 301,
            'order_no' => $orderNo,
            'failure_reason' => 'gateway timeout',
            'created_at' => '2030-06-10 10:10:00',
            'updated_at' => '2030-06-10 10:11:00',
        ]);

        DB::table('device_command_logs')->insert([
            'command_id' => 601,
            'command_no' => 'CMD-DETAIL-001',
            'log_type' => 'status_change',
            'from_status' => 'PENDING',
            'to_status' => 'FAILED',
            'message' => 'gateway timeout',
            'payload_json' => json_encode(['retryable' => true], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => '2030-06-10 10:11:00',
            'updated_at' => '2030-06-10 10:11:00',
        ]);

        DB::table('device_receipts')->insert([
            'device_id' => 501,
            'receipt_no' => 'DR-001',
            'source_type' => 'device_callback',
            'identity_hash' => 'hash-device-receipt-001',
            'command_no' => 'CMD-DETAIL-001',
            'message_id' => 'msg-001',
            'serial' => 'serial-001',
            'vendor_request_no' => 'vendor-001',
            'device_sn' => 'sn-001',
            'occurred_at' => '2030-06-10 10:11:30',
            'created_at' => '2030-06-10 10:11:30',
            'updated_at' => '2030-06-10 10:11:30',
        ]);

        DB::table('device_alerts')->insert([
            'alert_type' => 'device_offline',
            'alert_level' => 'high',
            'device_id' => 501,
            'command_no' => 'CMD-DETAIL-001',
            'receipt_no' => 'DR-001',
            'message' => 'Device offline after open door command',
            'context_json' => json_encode(['source' => 'order_detail_test'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'escalated' => 1,
            'occurred_at' => '2030-06-10 10:12:00',
            'created_at' => '2030-06-10 10:12:00',
            'updated_at' => '2030-06-10 10:12:00',
        ]);
    }

    private function seedBillingRecords(string $orderNo): void
    {
        DB::table('billing_snapshots')->insert([
            'id' => 701,
            'billing_snapshot_no' => 'BS-DETAIL-CREATED-001',
            'scenario' => 'order_preview',
            'snapshot_type' => 'preview',
            'quote_token' => 'quote-001',
            'version_fingerprint' => 'version-001',
            'order_no' => $orderNo,
            'request_payload' => json_encode(['order_no' => $orderNo], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'billing_result' => json_encode(['final_amount' => '66.00'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'price_breakdown' => json_encode([
                'summary' => [
                    'final_amount' => '66.00',
                    'original_amount' => '88.00',
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'committed_at' => '2030-06-10 10:00:00',
            'quote_expires_at' => '2030-06-10 10:05:00',
            'created_at' => '2030-06-10 10:00:00',
            'updated_at' => '2030-06-10 10:00:00',
        ]);

        DB::table('billing_details')->insert([
            'billing_snapshot_id' => 'BS-DETAIL-CREATED-001',
            'detail_type' => 'time_slice',
            'code' => 'base_fee',
            'label' => 'Base Fee',
            'amount' => '66.00',
            'duration_seconds' => 7200,
            'sort_order' => 0,
            'detail_payload' => json_encode([
                'code' => 'base_fee',
                'label' => 'Base Fee',
                'amount' => '66.00',
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => '2030-06-10 10:00:00',
            'updated_at' => '2030-06-10 10:00:00',
        ]);

        DB::table('billing_anomaly_records')->insert([
            'anomaly_no' => 'BAN-001',
            'billing_snapshot_no' => 'BS-DETAIL-CREATED-001',
            'order_no' => $orderNo,
            'anomaly_type' => 'snapshot_projection_mismatch',
            'status' => 'open',
            'mismatch_payload' => json_encode(['expected' => '66.00', 'actual' => '68.00'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'meta' => json_encode(['source' => 'detail_test'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'detected_at' => '2030-06-10 10:13:00',
            'created_at' => '2030-06-10 10:13:00',
            'updated_at' => '2030-06-10 10:13:00',
        ]);

        DB::table('orders')
            ->where('order_no', $orderNo)
            ->update([
                'meta' => json_encode([
                    'store_name' => 'Store 9',
                    'room_name' => 'VIP Room A01',
                    'nickname' => 'Detail User',
                    'billing_snapshot_id' => 'BS-DETAIL-CREATED-001',
                    'price_snapshot' => [
                        'billing_snapshot_id' => 'BS-DETAIL-CREATED-001',
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]);
    }
}
