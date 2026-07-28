<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Member;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminUserMemberCenterApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh', [
            '--force' => true,
        ]);

        Artisan::call('migrate', [
            '--path' => 'database/migrations/user',
            '--realpath' => false,
            '--force' => true,
        ]);

        Artisan::call('migrate', [
            '--path' => 'database/migrations/member',
            '--realpath' => false,
            '--force' => true,
        ]);

        Artisan::call('migrate', [
            '--path' => 'database/migrations/store',
            '--realpath' => false,
            '--force' => true,
        ]);

        Artisan::call('migrate', [
            '--path' => 'database/migrations/wallet',
            '--realpath' => false,
            '--force' => true,
        ]);

        Artisan::call('migrate', [
            '--path' => 'database/migrations/points',
            '--realpath' => false,
            '--force' => true,
        ]);

        Artisan::call('migrate', [
            '--path' => 'database/migrations/benefit',
            '--realpath' => false,
            '--force' => true,
        ]);

        Artisan::call('migrate', [
            '--path' => 'database/migrations/order',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_admin_can_list_users_with_member_summary_filters(): void
    {
        $this->withAdminToken();

        $levelId = $this->insertMemberLevel('黄金会员');
        $storeId = $this->insertStore('会员门店');

        $userId = $this->insertUser([
            'name' => '测试用户',
            'email' => 'member-center@example.com',
            'mobile' => '13800138000',
            'nickname' => '小蛋壳',
            'real_name' => '张三',
            'legacy_member_id' => 8001,
            'status' => 'active',
        ]);

        $this->insertMemberProfile($userId, $levelId, [
            'paid_amount_total' => '320.00',
            'order_count_total' => 6,
            'available_points' => 188,
            'time_long_total' => 240,
            'status' => 'active',
        ]);

        $this->insertMemberStoreProfile($userId, $storeId, [
            'admin_remark' => '高频到店用户',
        ]);

        $this->insertUser([
            'name' => '其他用户',
            'email' => 'other-member@example.com',
            'mobile' => '13900139000',
            'status' => 'disabled',
        ]);

        $response = $this->getJson("/api/admin/users?keyword=测试&status=active&member_status=active&store_id={$storeId}");

        $response
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.items.0.id', $userId)
            ->assertJsonPath('data.items.0.name', '测试用户')
            ->assertJsonPath('data.items.0.member_level_name', '黄金会员')
            ->assertJsonPath('data.items.0.status_text', '正常')
            ->assertJsonPath('data.items.0.paid_amount_total', '320.00')
            ->assertJsonPath('data.items.0.available_points', 188)
            ->assertJsonPath('data.items.0.order_count_total', 6);
    }

    public function test_admin_can_view_user_detail_and_update_store_profile_and_restriction(): void
    {
        $this->withAdminToken();

        $levelId = $this->insertMemberLevel('白金会员');
        $storeId = $this->insertStore('资产门店');
        $userId = $this->insertUser([
            'name' => '资产用户',
            'email' => 'asset-member@example.com',
            'mobile' => '13700137000',
            'nickname' => '资产昵称',
            'openid' => 'openid-user-1',
            'unionid' => 'unionid-user-1',
            'legacy_member_id' => 9001,
        ]);

        $this->insertMemberProfile($userId, $levelId, [
            'paid_amount_total' => '520.00',
            'order_count_total' => 3,
            'available_points' => 88,
            'time_long_total' => 180,
            'status' => 'active',
        ]);

        $walletAccountId = $this->insertWalletAccount($userId, [
            'franchisee_id' => 1,
            'principal_balance' => '100.00',
            'gift_balance' => '30.00',
            'total_balance' => '130.00',
            'total_recharged_amount' => '500.00',
            'total_consumed_amount' => '370.00',
        ]);
        $this->insertWalletTransaction($walletAccountId, $userId, $storeId, [
            'transaction_no' => 'WT-1001',
            'transaction_type' => 'consume',
            'direction' => 'debit',
            'total_amount' => '88.00',
            'before_total_balance' => '218.00',
            'after_total_balance' => '130.00',
            'remark' => '门店消费',
            'order_no' => 'ORD-USER-001',
        ]);

        $pointsAccountId = $this->insertPointsAccount($userId, [
            'available_points' => 88,
            'total_earned_points' => 120,
            'total_spent_points' => 32,
        ]);
        $this->insertPointsTransaction($pointsAccountId, $userId, [
            'transaction_no' => 'PT-1001',
            'transaction_type' => 'consume',
            'direction' => 'debit',
            'points' => 20,
            'before_points' => 108,
            'after_points' => 88,
            'remark' => '订单抵扣',
        ]);

        $benefitId = $this->insertMemberBenefit($userId, $storeId, [
            'benefit_no' => 'BEN-1001',
            'benefit_type' => 'coupon',
            'name' => '代金券',
            'status' => 'active',
            'remaining_quantity' => 1,
        ]);
        $this->insertBenefitUsageLog($benefitId, $userId, [
            'usage_no' => 'BUG-1001',
            'action_type' => 'use',
            'quantity' => 1,
            'before_balance' => 2,
            'after_balance' => 1,
            'remark' => '预约使用',
            'source_no' => 'ORD-USER-001',
        ]);

        $this->insertOrder($userId, $storeId, [
            'order_no' => 'ORD-USER-001',
            'status' => 'completed',
            'order_type' => 'reservation',
            'ordered_at' => now()->subDay(),
            'completed_at' => now(),
        ]);
        $this->insertOrderAmountSnapshot('ORD-USER-001', [
            'snapshot_no' => 'SNAP-USER-001',
            'paid_amount' => '128.00',
        ]);

        $this->insertMemberStoreProfile($userId, $storeId, [
            'nick_name' => '老朋友',
            'admin_remark' => '原备注',
            'last_service_note' => '原服务备注',
        ]);

        $detailResponse = $this->getJson("/api/admin/users/{$userId}");

        $detailResponse
            ->assertOk()
            ->assertJsonPath('data.basic_info.name', '资产用户')
            ->assertJsonPath('data.member_profile.member_level_name', '白金会员')
            ->assertJsonPath('data.wallet_summary.total_balance', '130.00')
            ->assertJsonPath('data.points_summary.available_points', 88)
            ->assertJsonPath('data.benefit_summary.benefit_count', 1)
            ->assertJsonPath('data.order_summary.order_count', 1)
            ->assertJsonPath('data.recent_orders.0.order_no', 'ORD-USER-001')
            ->assertJsonPath('data.wallet_transactions.0.transaction_no', 'WT-1001')
            ->assertJsonPath('data.points_transactions.0.transaction_no', 'PT-1001')
            ->assertJsonPath('data.benefit_usage_logs.0.usage_no', 'BUG-1001')
            ->assertJsonPath('data.store_profiles.0.store_id', $storeId);

        $updateProfileResponse = $this->putJson("/api/admin/users/{$userId}/store-profiles/{$storeId}", [
            'nick_name' => '新昵称',
            'admin_remark' => '重点会员，关注续费',
            'last_service_note' => '本周三回访',
        ]);

        $updateProfileResponse
            ->assertOk()
            ->assertJsonPath('data.store_id', $storeId)
            ->assertJsonPath('data.nick_name', '新昵称')
            ->assertJsonPath('data.admin_remark', '重点会员，关注续费');

        $this->assertDatabaseHas('member_store_profiles', [
            'user_id' => $userId,
            'store_id' => $storeId,
            'nick_name' => '新昵称',
            'admin_remark' => '重点会员，关注续费',
            'last_service_note' => '本周三回访',
        ]);

        $restrictionResponse = $this->postJson("/api/admin/users/{$userId}/access-restrictions", [
            'store_id' => $storeId,
            'restriction_type' => 'forbid_open_table',
            'status' => 'active',
            'reason' => '恶意逃单',
            'operator_id' => 9001,
            'meta' => ['source' => 'manual_review'],
        ]);

        $restrictionResponse
            ->assertOk()
            ->assertJsonPath('data.store_id', $storeId)
            ->assertJsonPath('data.restriction_type', 'forbid_open_table')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.reason', '恶意逃单');

        $this->assertDatabaseHas('member_access_restrictions', [
            'user_id' => $userId,
            'store_id' => $storeId,
            'restriction_type' => 'forbid_open_table',
            'status' => 'active',
            'reason' => '恶意逃单',
            'operator_id' => 9001,
        ]);
    }

    private function insertMemberLevel(string $name): int
    {
        return (int) DB::table('member_levels')->insertGetId([
            'legacy_level_id' => null,
            'name' => $name,
            'required_paid_amount' => '0.00',
            'buy_discount_ratio' => '1.0000',
            'commission_ratio' => '0.0000',
            'cover_url' => null,
            'remark' => null,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertUser(array $overrides): int
    {
        return (int) DB::table('users')->insertGetId(array_merge([
            'name' => '默认用户',
            'email' => 'user-' . uniqid() . '@example.com',
            'email_verified_at' => now(),
            'password' => 'secret',
            'remember_token' => null,
            'legacy_member_id' => null,
            'mobile' => null,
            'nickname' => null,
            'real_name' => null,
            'avatar_url' => null,
            'openid' => null,
            'unionid' => null,
            'legacy_level_id' => null,
            'legacy_store_id' => null,
            'legacy_franchisee_id' => null,
            'status' => 'active',
            'profile_meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertMemberProfile(int $userId, int $levelId, array $overrides = []): void
    {
        DB::table('member_profiles')->insert(array_merge([
            'user_id' => $userId,
            'member_level_id' => $levelId,
            'paid_amount_total' => '0.00',
            'order_count_total' => 0,
            'available_points' => 0,
            'time_long_total' => 0,
            'status' => 'active',
            'meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    private function insertStore(string $name): int
    {
        return (int) DB::table('stores')->insertGetId([
            'legacy_store_id' => null,
            'franchisee_id' => 1,
            'code' => 'STORE-' . strtoupper(substr(md5($name), 0, 6)),
            'name' => $name,
            'status' => 'published',
            'open_status' => 'open',
            'primary_business_type' => 'general',
            'store_types' => null,
            'contact_name' => null,
            'contact_mobile' => null,
            'geo_lat' => null,
            'geo_lng' => null,
            'published_at' => now(),
            'renewed_at' => now(),
            'expired_at' => now()->addYear(),
            'meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertMemberStoreProfile(int $userId, int $storeId, array $overrides = []): void
    {
        DB::table('member_store_profiles')->insert(array_merge([
            'user_id' => $userId,
            'store_id' => $storeId,
            'nick_name' => null,
            'admin_remark' => null,
            'last_service_note' => null,
            'meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertWalletAccount(int $userId, array $overrides = []): int
    {
        return (int) DB::table('wallet_accounts')->insertGetId(array_merge([
            'user_id' => $userId,
            'franchisee_id' => 1,
            'principal_balance' => '0.00',
            'gift_balance' => '0.00',
            'total_balance' => '0.00',
            'frozen_principal_balance' => '0.00',
            'frozen_gift_balance' => '0.00',
            'total_recharged_amount' => '0.00',
            'total_gift_amount' => '0.00',
            'total_consumed_amount' => '0.00',
            'total_refunded_amount' => '0.00',
            'recharge_count' => 0,
            'status' => 'active',
            'legacy_balance_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertWalletTransaction(int $walletAccountId, int $userId, int $storeId, array $overrides = []): void
    {
        DB::table('wallet_transactions')->insert(array_merge([
            'transaction_no' => 'WT-' . strtoupper(substr(md5((string) microtime(true)), 0, 10)),
            'wallet_account_id' => $walletAccountId,
            'user_id' => $userId,
            'franchisee_id' => 1,
            'store_id' => $storeId,
            'direction' => 'debit',
            'transaction_type' => 'consume',
            'principal_amount' => '0.00',
            'gift_amount' => '0.00',
            'total_amount' => '0.00',
            'before_principal_balance' => '0.00',
            'before_gift_balance' => '0.00',
            'before_total_balance' => '0.00',
            'after_principal_balance' => '0.00',
            'after_gift_balance' => '0.00',
            'after_total_balance' => '0.00',
            'order_no' => null,
            'renewal_no' => null,
            'payment_transaction_no' => null,
            'refund_transaction_no' => null,
            'summary_amount' => '0.00',
            'source_module' => 'wallet',
            'source_type' => 'wallet_adjustment',
            'source_id' => 'wallet-adjustment-1',
            'idempotency_key' => 'wallet-' . uniqid(),
            'related_transaction_id' => null,
            'operator_type' => 'admin',
            'operator_id' => 1,
            'remark' => '',
            'occurred_at' => now(),
            'created_at' => now(),
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertPointsAccount(int $userId, array $overrides = []): int
    {
        return (int) DB::table('points_accounts')->insertGetId(array_merge([
            'user_id' => $userId,
            'scope_type' => 'platform',
            'scope_id' => 0,
            'available_points' => 0,
            'frozen_points' => 0,
            'expiring_points' => 0,
            'total_earned_points' => 0,
            'total_spent_points' => 0,
            'total_expired_points' => 0,
            'next_expire_at' => null,
            'version' => 0,
            'status' => 'active',
            'legacy_member_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertPointsTransaction(int $accountId, int $userId, array $overrides = []): void
    {
        DB::table('points_transactions')->insert(array_merge([
            'transaction_no' => 'PT-' . strtoupper(substr(md5((string) microtime(true)), 0, 10)),
            'points_account_id' => $accountId,
            'user_id' => $userId,
            'scope_type' => 'platform',
            'scope_id' => 0,
            'direction' => 'credit',
            'transaction_type' => 'earn',
            'points' => 0,
            'before_points' => 0,
            'after_points' => 0,
            'frozen_points_delta' => 0,
            'source_module' => 'points',
            'source_type' => 'points_adjustment',
            'source_id' => 'points-adjustment-1',
            'source_no' => null,
            'idempotency_key' => 'points-' . uniqid(),
            'expire_at' => null,
            'related_transaction_id' => null,
            'operator_type' => 'admin',
            'operator_id' => 1,
            'remark' => '',
            'occurred_at' => now(),
            'created_at' => now(),
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertMemberBenefit(int $userId, int $storeId, array $overrides = []): int
    {
        return (int) DB::table('member_benefits')->insertGetId(array_merge([
            'benefit_no' => 'BEN-' . strtoupper(substr(md5((string) microtime(true)), 0, 10)),
            'template_id' => null,
            'user_id' => $userId,
            'benefit_type' => 'coupon',
            'source_type' => 'purchase',
            'source_id' => null,
            'source_no' => null,
            'franchisee_id' => 1,
            'store_id' => $storeId,
            'name' => '默认权益',
            'status' => 'active',
            'total_quantity' => 1,
            'remaining_quantity' => 1,
            'remaining_minutes' => 0,
            'remaining_amount' => '0.00',
            'valid_from' => now(),
            'valid_until' => now()->addMonth(),
            'source_order_no' => null,
            'third_channel_type' => null,
            'third_voucher_code' => null,
            'third_verify_id' => null,
            'third_payload' => null,
            'rule_snapshot' => null,
            'legacy_card_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertBenefitUsageLog(int $benefitId, int $userId, array $overrides = []): void
    {
        DB::table('benefit_usage_logs')->insert(array_merge([
            'usage_no' => 'BUG-' . strtoupper(substr(md5((string) microtime(true)), 0, 10)),
            'member_benefit_id' => $benefitId,
            'benefit_no' => 'BEN-SNAPSHOT',
            'template_id' => null,
            'user_id' => $userId,
            'action_type' => 'grant',
            'quantity' => 1,
            'before_balance' => 0,
            'after_balance' => 1,
            'source_module' => 'benefit',
            'source_type' => 'benefit_usage',
            'source_id' => 'benefit-usage-1',
            'source_no' => null,
            'idempotency_key' => 'benefit-' . uniqid(),
            'operator_type' => 'system',
            'operator_id' => null,
            'remark' => null,
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertOrder(int $userId, int $storeId, array $overrides = []): void
    {
        DB::table('orders')->insert(array_merge([
            'order_no' => 'ORD-' . strtoupper(substr(md5((string) microtime(true)), 0, 10)),
            'order_type' => 'reservation',
            'status' => 'completed',
            'member_id' => $userId,
            'merchant_id' => null,
            'store_id' => $storeId,
            'room_id' => null,
            'original_amount' => '0.00',
            'final_amount' => '0.00',
            'ordered_at' => now(),
            'paid_at' => now(),
            'completed_at' => now(),
            'legacy_source_table' => null,
            'legacy_source_id' => null,
            'meta' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertOrderAmountSnapshot(string $orderNo, array $overrides = []): void
    {
        DB::table('order_amount_snapshots')->insert(array_merge([
            'snapshot_no' => 'SNAP-' . strtoupper(substr(md5($orderNo . microtime(true)), 0, 10)),
            'snapshot_type' => 'main_order',
            'order_no' => $orderNo,
            'parent_order_no' => null,
            'renewal_no' => null,
            'currency' => 'CNY',
            'list_price_amount' => '0.00',
            'original_amount' => '0.00',
            'discount_amount' => '0.00',
            'coupon_amount' => '0.00',
            'benefit_writeoff_amount' => '0.00',
            'wallet_principal_amount' => '0.00',
            'wallet_gift_amount' => '0.00',
            'channel_paid_amount' => '0.00',
            'payable_amount' => '0.00',
            'paid_amount' => '0.00',
            'refund_amount' => '0.00',
            'final_amount' => '0.00',
            'summary_amount' => '0.00',
            'source_module' => 'order_center',
            'reconcile_status' => 'pending',
            'meta' => null,
            'captured_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
