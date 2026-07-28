<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Order;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminOrderListApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('payment_callback_logs');
        Schema::dropIfExists('refund_transactions');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('order_operation_logs');
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('order_state_logs');
        Schema::dropIfExists('order_amount_snapshots');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('store_business_hours');
        Schema::dropIfExists('store_images');
        Schema::dropIfExists('store_third_party_bindings');
        Schema::dropIfExists('store_feature_flags');
        Schema::dropIfExists('store_profiles');
        Schema::dropIfExists('store_status_logs');
        Schema::dropIfExists('store_subscriptions');
        Schema::dropIfExists('stores');
        Schema::dropIfExists('franchisee_status_logs');
        Schema::dropIfExists('franchisee_contracts');
        Schema::dropIfExists('franchisees');
        Schema::dropIfExists('migrations');
        Schema::enableForeignKeyConstraints();

        Artisan::call('migrate:install');
        Artisan::call('migrate', [
            '--path' => 'database/migrations/franchisee',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/store',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/order',
            '--realpath' => false,
            '--force' => true,
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/payment',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_admin_orders_list_returns_aggregated_fields_and_supports_filters_and_sorting(): void
    {
        $this->seedAdminOrderFixtures();

        $response = $this->getJson('/api/admin/orders?payment_status=paid&sort_by=paid_amount&sort_order=desc');

        $response
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.items.0.order_no', 'ORD-002')
            ->assertJsonPath('data.items.0.user_display_name', 'Alice')
            ->assertJsonPath('data.items.0.franchisee_name', 'North Alliance')
            ->assertJsonPath('data.items.0.store_name', 'Hangzhou West Store')
            ->assertJsonPath('data.items.0.room_name', 'VIP Room B02')
            ->assertJsonPath('data.items.0.payment_status', 'paid')
            ->assertJsonPath('data.items.0.paid_amount', '188.00')
            ->assertJsonPath('data.items.0.channel', 'wechat')
            ->assertJsonPath('data.items.0.use_start_at', '2030-06-10 09:00:00')
            ->assertJsonPath('data.items.0.use_end_at', '2030-06-10 11:00:00');

        $timeFieldFiltered = $this->getJson('/api/admin/orders?time_field=use_start_at&date_from=2030-06-10&date_to=2030-06-10');
        $timeFieldFiltered
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.items.0.order_no', 'ORD-002');

        $franchiseeFiltered = $this->getJson('/api/admin/orders?franchisee_id=1');
        $franchiseeFiltered
            ->assertOk()
            ->assertJsonPath('data.meta.total', 2);

        $unpaidFiltered = $this->getJson('/api/admin/orders?payment_status=unpaid');
        $unpaidFiltered
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.items.0.order_no', 'ORD-001')
            ->assertJsonPath('data.items.0.payment_status', 'unpaid');
    }

    public function test_admin_order_export_job_returns_queued_payload(): void
    {
        $response = $this->postJson('/api/admin/orders/export-jobs', [
            'order_no' => 'ORD-002',
            'payment_status' => 'paid',
            'time_field' => 'created_at',
            'sort_by' => 'paid_amount',
            'sort_order' => 'desc',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.status', 'queued')
            ->assertJsonPath('data.filters_snapshot.order_no', 'ORD-002')
            ->assertJsonPath('data.filters_snapshot.payment_status', 'paid')
            ->assertJsonPath('data.filters_snapshot.sort_by', 'paid_amount')
            ->assertJsonPath('data.columns.0', 'order_no');
    }

    private function seedAdminOrderFixtures(): void
    {
        DB::table('franchisees')->insert([
            [
                'id' => 1,
                'legacy_com_id' => 101,
                'name' => 'North Alliance',
                'status' => 'active',
                'created_at' => '2030-06-01 00:00:00',
                'updated_at' => '2030-06-01 00:00:00',
            ],
            [
                'id' => 2,
                'legacy_com_id' => 102,
                'name' => 'South Alliance',
                'status' => 'active',
                'created_at' => '2030-06-01 00:00:00',
                'updated_at' => '2030-06-01 00:00:00',
            ],
        ]);

        DB::table('stores')->insert([
            [
                'id' => 1,
                'legacy_store_id' => 201,
                'franchisee_id' => 1,
                'code' => 'HZ-001',
                'name' => 'Hangzhou West Store',
                'status' => 'active',
                'open_status' => 'open',
                'primary_business_type' => 'general',
                'created_at' => '2030-06-01 00:00:00',
                'updated_at' => '2030-06-01 00:00:00',
            ],
            [
                'id' => 2,
                'legacy_store_id' => 202,
                'franchisee_id' => 2,
                'code' => 'SH-001',
                'name' => 'Shanghai East Store',
                'status' => 'active',
                'open_status' => 'open',
                'primary_business_type' => 'general',
                'created_at' => '2030-06-01 00:00:00',
                'updated_at' => '2030-06-01 00:00:00',
            ],
        ]);

        DB::table('orders')->insert([
            [
                'id' => 1,
                'order_no' => 'ORD-001',
                'order_type' => 'booking',
                'status' => 'PENDING_PAYMENT',
                'member_id' => 1001,
                'store_id' => 1,
                'room_id' => 301,
                'original_amount' => 88.00,
                'final_amount' => 88.00,
                'ordered_at' => '2030-06-09 10:00:00',
                'paid_at' => null,
                'meta' => json_encode(['nickname' => 'NoPay User'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'created_at' => '2030-06-09 10:00:00',
                'updated_at' => '2030-06-09 10:00:00',
            ],
            [
                'id' => 2,
                'order_no' => 'ORD-002',
                'order_type' => 'booking',
                'status' => 'COMPLETED',
                'member_id' => 1002,
                'store_id' => 1,
                'room_id' => 302,
                'original_amount' => 188.00,
                'final_amount' => 188.00,
                'ordered_at' => '2030-06-10 08:00:00',
                'paid_at' => '2030-06-10 08:10:00',
                'meta' => json_encode(['member_name' => 'Alice'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'created_at' => '2030-06-10 08:00:00',
                'updated_at' => '2030-06-10 08:00:00',
            ],
            [
                'id' => 3,
                'order_no' => 'ORD-003',
                'order_type' => 'booking',
                'status' => 'CANCELLED',
                'member_id' => 1003,
                'store_id' => 2,
                'room_id' => 303,
                'original_amount' => 66.00,
                'final_amount' => 66.00,
                'ordered_at' => '2030-06-08 09:00:00',
                'paid_at' => null,
                'meta' => json_encode([], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'created_at' => '2030-06-08 09:00:00',
                'updated_at' => '2030-06-08 09:00:00',
            ],
        ]);

        DB::table('order_items')->insert([
            [
                'order_no' => 'ORD-001',
                'item_type' => 'booking_room_slot',
                'resource_id' => 301,
                'resource_name' => 'VIP Room A01',
                'room_id' => 301,
                'start_at' => '2030-06-09 12:00:00',
                'end_at' => '2030-06-09 13:00:00',
                'quantity' => 1,
                'unit_price' => 88.00,
                'line_amount' => 88.00,
                'created_at' => '2030-06-09 10:00:00',
                'updated_at' => '2030-06-09 10:00:00',
            ],
            [
                'order_no' => 'ORD-002',
                'item_type' => 'booking_room_slot',
                'resource_id' => 302,
                'resource_name' => 'VIP Room B02',
                'room_id' => 302,
                'start_at' => '2030-06-10 09:00:00',
                'end_at' => '2030-06-10 11:00:00',
                'quantity' => 1,
                'unit_price' => 188.00,
                'line_amount' => 188.00,
                'created_at' => '2030-06-10 08:00:00',
                'updated_at' => '2030-06-10 08:00:00',
            ],
            [
                'order_no' => 'ORD-003',
                'item_type' => 'booking_room_slot',
                'resource_id' => 303,
                'resource_name' => 'VIP Room C03',
                'room_id' => 303,
                'start_at' => '2030-06-08 13:00:00',
                'end_at' => '2030-06-08 15:00:00',
                'quantity' => 1,
                'unit_price' => 66.00,
                'line_amount' => 66.00,
                'created_at' => '2030-06-08 09:00:00',
                'updated_at' => '2030-06-08 09:00:00',
            ],
        ]);

        DB::table('payment_transactions')->insert([
            [
                'id' => 1,
                'payment_transaction_no' => 'PT-001',
                'payment_order_no' => 'PO-001',
                'order_no' => 'ORD-002',
                'channel_code' => 'wechat',
                'status' => 'PENDING',
                'requested_amount' => 188.00,
                'confirmed_amount' => 0,
                'summary_amount' => 0,
                'payer_id' => 'openid-alice',
                'paid_at' => null,
                'created_at' => '2030-06-10 08:05:00',
                'updated_at' => '2030-06-10 08:05:00',
            ],
            [
                'id' => 2,
                'payment_transaction_no' => 'PT-002',
                'payment_order_no' => 'PO-002',
                'order_no' => 'ORD-002',
                'channel_code' => 'wechat',
                'status' => 'SUCCEEDED',
                'requested_amount' => 188.00,
                'confirmed_amount' => 188.00,
                'summary_amount' => 188.00,
                'payer_id' => 'openid-alice',
                'paid_at' => '2030-06-10 08:10:00',
                'created_at' => '2030-06-10 08:10:00',
                'updated_at' => '2030-06-10 08:10:00',
            ],
            [
                'id' => 3,
                'payment_transaction_no' => 'PT-003',
                'payment_order_no' => 'PO-003',
                'order_no' => 'ORD-003',
                'channel_code' => 'fuyou',
                'status' => 'FAILED',
                'requested_amount' => 66.00,
                'confirmed_amount' => 0,
                'summary_amount' => 0,
                'payer_id' => 'openid-cancel',
                'paid_at' => null,
                'created_at' => '2030-06-08 09:05:00',
                'updated_at' => '2030-06-08 09:05:00',
            ],
        ]);
    }
}
