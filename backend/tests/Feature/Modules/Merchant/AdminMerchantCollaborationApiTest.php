<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Merchant;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminMerchantCollaborationApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh', [
            '--force' => true,
        ]);

        foreach ([
            'database/migrations/franchisee',
            'database/migrations/store',
            'database/migrations/room',
            'database/migrations/order',
            'database/migrations/merchant_account',
            'database/migrations/merchant_permission',
            'database/migrations/merchant',
        ] as $path) {
            Artisan::call('migrate', [
                '--path' => $path,
                '--realpath' => false,
                '--force' => true,
            ]);
        }
    }

    public function test_admin_merchant_collaboration_endpoints_return_operational_views_and_allow_ticket_actions(): void
    {
        $this->seedFixtures();
        $tokenTest = $this->withAdminToken('platform_admin');

        $tokenTest
            ->getJson('/api/admin/merchant-collaboration/overview')
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.summary.pending_cleaning_count', 1)
            ->assertJsonPath('data.summary.active_cleaner_count', 1);

        $tokenTest
            ->getJson('/api/admin/merchant-collaboration/cleaning-tasks')
            ->assertOk()
            ->assertJsonPath('data.items.0.room_name', 'Room A01')
            ->assertJsonPath('data.items.0.task_status', 'pending');

        $tokenTest
            ->getJson('/api/admin/merchant-collaboration/recovery-flows')
            ->assertOk()
            ->assertJsonPath('data.items.0.order_no', 'ORD-REC-001')
            ->assertJsonPath('data.items.0.healthy', false);

        $createResponse = $tokenTest
            ->postJson('/api/admin/merchant-collaboration/issues', [
                'store_id' => 1,
                'room_id' => 1,
                'order_no' => 'ORD-REC-001',
                'anomaly_type' => 'room_state_mismatch',
                'severity' => 'high',
                'title' => 'Room state not recovered',
                'description' => 'Room stayed in WAIT_CLEAN after order completed.',
                'latest_follow_up' => 'Initial triage from support desk.',
            ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.title', 'Room state not recovered')
            ->assertJsonPath('data.status', 'open');

        $ticketNo = (string) $createResponse->json('data.ticket_no');

        $tokenTest
            ->postJson("/api/admin/merchant-collaboration/issues/{$ticketNo}/follow-up", [
                'follow_up' => 'Assigned to cleaning lead.',
                'status' => 'processing',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'processing')
            ->assertJsonPath('data.latest_follow_up', 'Assigned to cleaning lead.');

        $tokenTest
            ->postJson("/api/admin/merchant-collaboration/issues/{$ticketNo}/resolve", [
                'resolution_summary' => 'Manual room recovery completed and cleaner notified.',
                'follow_up' => 'Closed after verification.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.resolution_summary', 'Manual room recovery completed and cleaner notified.');
    }

    private function seedFixtures(): void
    {
        DB::table('franchisees')->insert([
            'id' => 1,
            'legacy_com_id' => 1001,
            'name' => 'North Alliance',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('stores')->insert([
            'id' => 1,
            'legacy_store_id' => 2001,
            'franchisee_id' => 1,
            'code' => 'STORE-001',
            'name' => 'Hangzhou West Store',
            'status' => 'active',
            'open_status' => 'open',
            'primary_business_type' => 'general',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('room_types')->insert([
            'id' => 1,
            'store_id' => 1,
            'name' => 'VIP',
            'code' => 'VIP',
            'business_type' => 'general',
            'size_type' => 'medium',
            'sort' => 1,
            'enabled_flag' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rooms')->insert([
            'id' => 1,
            'store_id' => 1,
            'room_type_id' => 1,
            'name' => 'Room A01',
            'code' => 'A01',
            'capacity' => 6,
            'status' => 'active',
            'sort' => 1,
            'enabled_flag' => 1,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        DB::table('merchant_users')->insert([
            'id' => 1,
            'display_name' => 'Cleaner Li',
            'status' => 'active',
            'default_store_id' => 1,
            'account_type_hint' => 'cleaner',
            'mobile' => '13800000001',
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        DB::table('merchant_roles')->insert([
            'id' => 1,
            'role_code' => 'cleaner',
            'role_name' => 'Cleaner',
            'role_scope' => 'merchant',
            'status' => 'active',
            'is_system' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('merchant_user_roles')->insert([
            'merchant_user_id' => 1,
            'role_id' => 1,
            'membership_identifier' => 'cleaner-1',
            'franchisee_id' => 1,
            'store_id' => 1,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('orders')->insert([
            'id' => 1,
            'order_no' => 'ORD-REC-001',
            'order_type' => 'booking_order',
            'status' => 'COMPLETED',
            'store_id' => 1,
            'room_id' => 1,
            'original_amount' => 188.00,
            'final_amount' => 188.00,
            'ordered_at' => now()->subHours(4),
            'completed_at' => now()->subHours(2),
            'created_at' => now()->subHours(4),
            'updated_at' => now()->subHours(2),
        ]);

        DB::table('order_state_logs')->insert([
            'log_no' => 'OSL-001',
            'order_no' => 'ORD-REC-001',
            'state_machine' => 'order',
            'from_state' => 'IN_PROGRESS',
            'to_state' => 'COMPLETED',
            'action' => 'complete_order',
            'occurred_at' => now()->subHours(2),
            'created_at' => now()->subHours(2),
            'updated_at' => now()->subHours(2),
        ]);

        DB::table('room_status_projections')->insert([
            'room_id' => 1,
            'store_id' => 1,
            'current_state' => 'WAIT_CLEAN',
            'current_order_id' => 1,
            'state_version' => 3,
            'last_action' => 'room_use_finished',
            'source' => 'room_state_projection',
            'last_changed_at' => now()->subMinutes(70),
            'created_at' => now()->subHours(3),
            'updated_at' => now()->subMinutes(70),
        ]);

        DB::table('room_state_logs')->insert([
            [
                'room_id' => 1,
                'store_id' => 1,
                'from_status' => 'IN_USE',
                'to_status' => 'WAIT_CLEAN',
                'action' => 'room_use_finished',
                'action_type' => 'system',
                'current_order_id' => 1,
                'state_version' => 2,
                'operator_type' => 'system',
                'operator_id' => null,
                'source' => 'room_state_service',
                'occurred_at' => now()->subMinutes(70),
                'created_at' => now()->subMinutes(70),
                'updated_at' => now()->subMinutes(70),
            ],
            [
                'room_id' => 1,
                'store_id' => 1,
                'from_status' => 'WAIT_CLEAN',
                'to_status' => 'CLEANING',
                'action' => 'room_clean_started',
                'action_type' => 'manual',
                'current_order_id' => 1,
                'state_version' => 3,
                'operator_type' => 'merchant',
                'operator_id' => 1,
                'source' => 'cleaning',
                'occurred_at' => now()->subMinutes(120),
                'created_at' => now()->subMinutes(120),
                'updated_at' => now()->subMinutes(120),
            ],
        ]);
    }
}
