<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\ThirdParty;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminThirdPartyPlatformCenterApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh', [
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
            '--path' => 'database/migrations/benefit',
            '--realpath' => false,
            '--force' => true,
        ]);

        Artisan::call('migrate', [
            '--path' => 'database/migrations/order',
            '--realpath' => false,
            '--force' => true,
        ]);

        Artisan::call('migrate', [
            '--path' => 'database/migrations/third_party',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_third_party_platform_center_returns_authorizations_mappings_and_exceptions(): void
    {
        $this->withAdminToken();

        $franchiseeId = $this->insertFranchisee('Platform Partner');
        $storeId = $this->insertStore($franchiseeId, 'West Lake Store');
        $this->insertBinding($storeId, 'douyin_coupon', 'active', [
            'token_status' => 'active',
            'access_token' => 'masked-token',
            'expires_at' => now()->addDay()->toDateTimeString(),
        ]);

        $this->insertBenefitTemplate('BT-TP-001', [
            'third_party_mapping' => [
                'channel_type' => 'douyin_coupon',
                'external_product_id' => 'DY-PROD-1',
                'external_sku_id' => 'DY-SKU-1',
                'mapped_store_ids' => [$storeId],
                'mapped_goods_codes' => ['DY-ROOM-1'],
                'settlement_mode' => 'channel_settle',
            ],
        ]);

        $this->insertOrderAndSnapshot($storeId, 'ORD-TP-001', '30.00');
        $this->insertWriteoffLog($storeId, 'TP-LOG-OK', 'douyin_coupon', true, 'success', 'writeoff success', [
            'logid' => 'dy-log-001',
        ]);
        $this->insertWriteoffLog($storeId, 'TP-LOG-FAIL', 'douyin_coupon', false, 'failed', 'unauthorized token expired', [
            'logid' => 'dy-log-002',
        ]);

        $overview = $this->getJson('/api/admin/third-party-platforms/overview');
        $overview
            ->assertOk()
            ->assertJsonPath('data.summary_cards.channel_total', 2)
            ->assertJsonPath('data.summary_cards.authorized_channel_total', 1)
            ->assertJsonPath('data.summary_cards.product_mapping_total', 1)
            ->assertJsonPath('data.summary_cards.writeoff_amount', '30.00');

        $authorizations = $this->getJson('/api/admin/third-party-platforms/authorizations?channel_type=douyin_coupon');
        $authorizations
            ->assertOk()
            ->assertJsonPath('data.items.0.channel', 'douyin_coupon')
            ->assertJsonPath('data.items.0.authorization_status', 'degraded')
            ->assertJsonPath('data.items.0.token_status', 'active')
            ->assertJsonPath('data.items.0.mapped_product_count', 1);

        $logs = $this->getJson('/api/admin/third-party-platforms/writeoff-logs?channel_type=douyin_coupon');
        $logs
            ->assertOk()
            ->assertJsonPath('data.items.0.log_no', 'TP-LOG-FAIL')
            ->assertJsonPath('data.items.0.logid', 'dy-log-002')
            ->assertJsonPath('data.items.0.exception_category', 'unauthorized');

        $exceptions = $this->getJson('/api/admin/third-party-platforms/exceptions?channel_type=douyin_coupon');
        $exceptions
            ->assertOk()
            ->assertJsonPath('data.items.0.category_code', 'unauthorized')
            ->assertJsonPath('data.items.0.channel', 'douyin_coupon');
    }

    private function insertFranchisee(string $name): int
    {
        return (int) DB::table('franchisees')->insertGetId([
            'name' => $name,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertStore(int $franchiseeId, string $name): int
    {
        return (int) DB::table('stores')->insertGetId([
            'franchisee_id' => $franchiseeId,
            'code' => 'STORE-TP-001',
            'name' => $name,
            'status' => 'active',
            'open_status' => 'open',
            'primary_business_type' => 'general',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function insertBinding(int $storeId, string $channel, string $bindingStatus, array $payload): void
    {
        DB::table('store_third_party_bindings')->insert([
            'store_id' => $storeId,
            'channel' => $channel,
            'business_type' => 'general',
            'binding_status' => $bindingStatus,
            'external_store_id' => 'ext-store-1',
            'external_shop_id' => 'ext-shop-1',
            'external_org_id' => 'ext-org-1',
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'bound_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);
    }

    /**
     * @param array<string, mixed> $ruleSnapshot
     */
    private function insertBenefitTemplate(string $templateNo, array $ruleSnapshot): void
    {
        DB::table('benefit_templates')->insert([
            'template_no' => $templateNo,
            'benefit_type' => 'third_party_coupon',
            'name' => 'Douyin Voucher Template',
            'status' => 'active',
            'stock_total' => 100,
            'stock_used' => 0,
            'claim_limit_per_user' => 1,
            'rule_snapshot' => json_encode($ruleSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'valid_from' => now(),
            'valid_until' => now()->addDays(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertOrderAndSnapshot(int $storeId, string $orderNo, string $writeoffAmount): void
    {
        DB::table('orders')->insert([
            'order_no' => $orderNo,
            'store_id' => $storeId,
            'order_type' => 'reservation',
            'status' => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('order_amount_snapshots')->insert([
            'snapshot_no' => 'SNAP-'.$orderNo,
            'order_no' => $orderNo,
            'snapshot_type' => 'main_order',
            'channel_paid_amount' => '88.00',
            'paid_amount' => '58.00',
            'coupon_amount' => '0.00',
            'benefit_writeoff_amount' => $writeoffAmount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array<string, mixed> $rawResponse
     */
    private function insertWriteoffLog(
        int $storeId,
        string $logNo,
        string $channel,
        bool $successful,
        string $status,
        string $message,
        array $rawResponse
    ): void {
        DB::table('third_party_coupon_logs')->insert([
            'log_no' => $logNo,
            'channel_type' => $channel,
            'action_type' => 'CONSUME',
            'request_no' => 'REQ-'.$logNo,
            'voucher_code' => 'VOUCHER-'.$logNo,
            'verify_id' => 'VERIFY-'.$logNo,
            'user_id' => 1,
            'store_id' => $storeId,
            'successful' => $successful,
            'status' => $status,
            'message' => $message,
            'raw_request' => json_encode(['voucher_code' => 'VOUCHER-'.$logNo], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'raw_response' => json_encode($rawResponse, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
