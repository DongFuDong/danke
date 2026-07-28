<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Franchisee;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FranchiseeAdminApiTest extends TestCase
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
            '--path' => 'database/migrations/settlement',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_admin_can_list_franchisees_with_required_filters_and_metrics(): void
    {
        $alphaId = $this->insertFranchisee([
            'name' => 'Alpha Franchisee',
            'status' => 'active',
            'contact_name' => 'Alice',
            'contact_mobile' => '13800000001',
        ]);
        $betaId = $this->insertFranchisee([
            'name' => 'Beta Franchisee',
            'status' => 'frozen',
            'contact_name' => 'Bob',
            'contact_mobile' => '13800000002',
        ]);

        $this->insertStore($alphaId, 'Alpha Store 1');
        $this->insertStore($alphaId, 'Alpha Store 2');
        $this->insertWallet($alphaId, '2568.20', '888.66');
        $this->insertWallet($betaId, '110.00', '0.00');

        $response = $this->getJson('/api/admin/franchisees?name=Alpha&contact_name=Alice&contact_mobile=13800000001&status=active');

        $response
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.items.0.id', $alphaId)
            ->assertJsonPath('data.items.0.name', 'Alpha Franchisee')
            ->assertJsonPath('data.items.0.store_count', 2)
            ->assertJsonPath('data.items.0.cumulative_revenue', '2568.20')
            ->assertJsonPath('data.items.0.withdrawable_amount', '888.66')
            ->assertJsonPath('data.items.0.status', 'active')
            ->assertJsonPath('data.items.0.status_text', '已启用');
    }

    public function test_admin_can_create_update_and_show_franchisee_detail_with_tabs_data(): void
    {
        $parentId = $this->insertFranchisee([
            'name' => 'Parent Franchisee',
            'status' => 'active',
        ]);

        $createResponse = $this->postJson('/api/admin/franchisees', [
            'legacy_com_id' => 901,
            'name' => 'New Franchisee',
            'status' => 'active',
            'parent_franchisee_id' => $parentId,
            'contact_name' => 'Carol',
            'contact_mobile' => '13900000001',
            'settlement_subject_name' => 'Carol Holdings',
            'remarks' => 'first onboard',
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.basic_info.name', 'New Franchisee')
            ->assertJsonPath('data.basic_info.parent_franchisee_id', $parentId)
            ->assertJsonPath('data.basic_info.contact_mobile', '13900000001')
            ->assertJsonPath('data.metrics.store_count', 0)
            ->assertJsonPath('data.metrics.cumulative_revenue', '0.00')
            ->assertJsonPath('data.metrics.withdrawable_amount', '0.00')
            ->assertJsonPath('data.finance_summary.available_balance', '0.00')
            ->assertJsonPath('data.revenue_sharing.exists', false);

        $franchiseeId = (int) $createResponse->json('data.id');

        $this->insertStore($franchiseeId, 'Seed Store', [
            'contact_name' => 'Store Owner',
            'contact_mobile' => '18800000001',
        ]);
        $this->insertWallet($franchiseeId, '300.00', '120.50', [
            'frozen_balance' => '30.00',
            'total_withdrawn_amount' => '50.00',
        ]);
        $this->insertContract($franchiseeId, 'FC-2026-001');
        $this->insertWithdrawRequest($franchiseeId, 'pending_review', '100.00', '0.00', '100.00');

        $updateResponse = $this->putJson(sprintf('/api/admin/franchisees/%d', $franchiseeId), [
            'legacy_com_id' => 901,
            'name' => 'Updated Franchisee',
            'parent_franchisee_id' => $parentId,
            'contact_name' => 'Carol Updated',
            'contact_mobile' => '13900000009',
            'settlement_subject_name' => 'Carol Updated Holdings',
            'remarks' => 'updated info',
        ]);

        $updateResponse
            ->assertOk()
            ->assertJsonPath('data.basic_info.name', 'Updated Franchisee')
            ->assertJsonPath('data.basic_info.contact_name', 'Carol Updated')
            ->assertJsonPath('data.metrics.store_count', 1)
            ->assertJsonPath('data.metrics.cumulative_revenue', '300.00')
            ->assertJsonPath('data.metrics.withdrawable_amount', '120.50')
            ->assertJsonPath('data.finance_summary.frozen_balance', '30.00')
            ->assertJsonPath('data.finance_summary.pending_review_count', 1)
            ->assertJsonPath('data.current_contract.contract_no', 'FC-2026-001');

        $showResponse = $this->getJson(sprintf('/api/admin/franchisees/%d', $franchiseeId));

        $showResponse
            ->assertOk()
            ->assertJsonPath('data.basic_info.name', 'Updated Franchisee')
            ->assertJsonPath('data.basic_info.parent_name', 'Parent Franchisee')
            ->assertJsonPath('data.metrics.store_count', 1)
            ->assertJsonPath('data.current_contract.contract_no', 'FC-2026-001')
            ->assertJsonPath('data.stores.0.name', 'Seed Store')
            ->assertJsonPath('data.finance_summary.available_balance', '120.50')
            ->assertJsonPath('data.operation_logs', []);
    }

    public function test_admin_can_manage_revenue_sharing_and_review_operation_logs(): void
    {
        $franchiseeId = $this->insertFranchisee([
            'legacy_com_id' => 778,
            'name' => 'Sharing Franchisee',
            'status' => 'active',
        ]);

        $initialResponse = $this->getJson(sprintf('/api/admin/franchisees/%d/revenue-sharing', $franchiseeId));
        $initialResponse
            ->assertOk()
            ->assertJsonPath('data.config.exists', false)
            ->assertJsonPath('data.history', []);

        $updateResponse = $this->putJson(sprintf('/api/admin/franchisees/%d/revenue-sharing', $franchiseeId), [
            'rule_name' => 'Franchisee Sharing Rule',
            'description' => 'default franchisee sharing setup',
            'settlement_base_mode' => 'gross_income',
            'include_principal_balance_flag' => true,
            'include_gift_balance_flag' => false,
            'include_third_party_subsidy_flag' => true,
            'platform_rate' => '0.1000',
            'franchisee_rate' => '0.7500',
            'agent_rate' => '0.1500',
            'withdraw_fee_ratio' => '0.0200',
            'agent_withdraw_fee_ratio' => '0.0100',
            'operator_user_id' => 9001,
            'remark' => 'first publish',
        ]);

        $updateResponse
            ->assertOk()
            ->assertJsonPath('data.config.exists', true)
            ->assertJsonPath('data.config.rule_name', 'Franchisee Sharing Rule')
            ->assertJsonPath('data.config.settlement_base_mode', 'gross_income')
            ->assertJsonPath('data.config.platform_rate', '0.1000')
            ->assertJsonPath('data.config.franchisee_rate', '0.7500')
            ->assertJsonPath('data.history.0.action', 'created')
            ->assertJsonPath('data.history.0.operator_user_id', 9001)
            ->assertJsonPath('data.history.0.after_snapshot.rule_name', 'Franchisee Sharing Rule');

        $this->assertDatabaseHas('settlement_rules', [
            'franchisee_id' => $franchiseeId,
            'rule_scope' => 'franchisee',
            'rule_name' => 'Franchisee Sharing Rule',
        ]);
        $this->assertDatabaseHas('settlement_rule_versions', [
            'rule_code' => sprintf('franchisee-%d-revenue-sharing', $franchiseeId),
            'version_no' => 1,
            'platform_rate' => '0.1000',
            'franchisee_rate' => '0.7500',
            'agent_rate' => '0.1500',
            'withdraw_fee_ratio' => '0.0200',
            'agent_withdraw_fee_ratio' => '0.0100',
        ]);
        $this->assertDatabaseHas('settlement_rule_logs', [
            'rule_code' => sprintf('franchisee-%d-revenue-sharing', $franchiseeId),
            'action' => 'created',
            'operator_user_id' => 9001,
            'remark' => 'first publish',
        ]);

        $operationLogsResponse = $this->getJson(sprintf('/api/admin/franchisees/%d/operation-logs', $franchiseeId));
        $operationLogsResponse
            ->assertOk()
            ->assertJsonPath('data.0.source', 'revenue_sharing')
            ->assertJsonPath('data.0.operator_user_id', 9001)
            ->assertJsonPath('data.0.after_snapshot.rule_name', 'Franchisee Sharing Rule');
    }

    public function test_enable_and_disable_actions_write_status_logs_and_aggregate_into_operation_logs(): void
    {
        $franchiseeId = $this->insertFranchisee([
            'name' => 'Toggle Franchisee',
            'status' => 'active',
        ]);

        $disableResponse = $this->putJson(sprintf('/api/admin/franchisees/%d/status', $franchiseeId), [
            'status' => 'frozen',
            'reason' => 'manual freeze',
            'operator_id' => 501,
        ]);

        $disableResponse
            ->assertOk()
            ->assertJsonPath('data.franchisee.status', 'frozen')
            ->assertJsonPath('data.status_log.to_status', 'frozen')
            ->assertJsonPath('data.status_log.reason', 'manual freeze');

        $enableResponse = $this->putJson(sprintf('/api/admin/franchisees/%d/status', $franchiseeId), [
            'status' => 'active',
            'reason' => 'manual reopen',
            'operator_id' => 502,
        ]);

        $enableResponse
            ->assertOk()
            ->assertJsonPath('data.franchisee.status', 'active')
            ->assertJsonPath('data.status_log.to_status', 'active')
            ->assertJsonPath('data.franchisee.status_logs.0.reason', 'manual reopen');

        $logsResponse = $this->getJson(sprintf('/api/admin/franchisees/%d/operation-logs', $franchiseeId));
        $logsResponse
            ->assertOk()
            ->assertJsonPath('data.0.source', 'status_log')
            ->assertJsonPath('data.0.remark', 'manual reopen')
            ->assertJsonPath('data.0.after_snapshot.status', 'active')
            ->assertJsonPath('data.1.after_snapshot.status', 'frozen');

        $this->assertDatabaseHas('franchisees', [
            'id' => $franchiseeId,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('franchisee_status_logs', [
            'franchisee_id' => $franchiseeId,
            'from_status' => 'active',
            'to_status' => 'frozen',
            'reason' => 'manual freeze',
            'operator_id' => 501,
        ]);
        $this->assertDatabaseHas('franchisee_status_logs', [
            'franchisee_id' => $franchiseeId,
            'from_status' => 'frozen',
            'to_status' => 'active',
            'reason' => 'manual reopen',
            'operator_id' => 502,
        ]);
    }

    public function test_admin_can_get_franchisee_stores_and_finance_summary_from_detail_subresources(): void
    {
        $franchiseeId = $this->insertFranchisee([
            'name' => 'Subresource Franchisee',
            'status' => 'active',
        ]);

        $this->insertStore($franchiseeId, 'Store A');
        $this->insertStore($franchiseeId, 'Store B', [
            'status' => 'draft',
            'open_status' => 'closed',
        ]);
        $this->insertWallet($franchiseeId, '600.00', '180.00', [
            'frozen_balance' => '40.00',
            'total_withdrawn_amount' => '120.00',
        ]);
        $this->insertWithdrawRequest($franchiseeId, 'pending_review', '90.00', '2.00', '88.00');
        $this->insertWithdrawRequest($franchiseeId, 'paid', '50.00', '1.00', '49.00');

        $storesResponse = $this->getJson(sprintf('/api/admin/franchisees/%d/stores', $franchiseeId));
        $storesResponse
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.franchisee_id', $franchiseeId);

        $financeResponse = $this->getJson(sprintf('/api/admin/franchisees/%d/finance-summary', $franchiseeId));
        $financeResponse
            ->assertOk()
            ->assertJsonPath('data.available_balance', '180.00')
            ->assertJsonPath('data.frozen_balance', '40.00')
            ->assertJsonPath('data.total_posted_amount', '600.00')
            ->assertJsonPath('data.total_withdrawn_amount', '120.00')
            ->assertJsonPath('data.pending_review_count', 1)
            ->assertJsonPath('data.paid_amount', '49.00');
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertFranchisee(array $overrides): int
    {
        return (int) DB::table('franchisees')->insertGetId(array_merge([
            'legacy_com_id' => null,
            'name' => 'Default Franchisee',
            'status' => 'draft',
            'parent_franchisee_id' => null,
            'contact_name' => null,
            'contact_mobile' => null,
            'settlement_subject_name' => null,
            'remarks' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertStore(int $franchiseeId, string $name, array $overrides = []): void
    {
        DB::table('stores')->insert(array_merge([
            'franchisee_id' => $franchiseeId,
            'code' => 'STORE-' . $franchiseeId . '-' . substr(md5($name), 0, 6),
            'name' => $name,
            'status' => 'published',
            'open_status' => 'open',
            'primary_business_type' => 'general',
            'contact_name' => null,
            'contact_mobile' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertWallet(int $franchiseeId, string $totalPostedAmount, string $availableBalance, array $overrides = []): void
    {
        DB::table('franchisee_wallets')->insert(array_merge([
            'franchisee_id' => $franchiseeId,
            'wallet_type' => 'settlement',
            'opening_balance' => '0.00',
            'available_balance' => $availableBalance,
            'frozen_balance' => '0.00',
            'total_posted_amount' => $totalPostedAmount,
            'total_withdrawn_amount' => '0.00',
            'status' => 'active',
            'legacy_com_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    private function insertContract(int $franchiseeId, string $contractNo): void
    {
        DB::table('franchisee_contracts')->insert([
            'franchisee_id' => $franchiseeId,
            'legacy_com_id' => null,
            'contract_no' => $contractNo,
            'status' => 'active',
            'signed_at' => now(),
            'effective_at' => now(),
            'expired_at' => now()->addYear(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertWithdrawRequest(
        int $franchiseeId,
        string $status,
        string $amount,
        string $feeAmount,
        string $netAmount
    ): void {
        DB::table('withdraw_requests')->insert([
            'request_no' => 'WR-' . $franchiseeId . '-' . strtoupper(substr(md5($status . $amount . $netAmount . microtime(true)), 0, 10)),
            'franchisee_id' => $franchiseeId,
            'wallet_id' => null,
            'wallet_type' => 'settlement',
            'amount' => $amount,
            'fee_amount' => $feeAmount,
            'net_amount' => $netAmount,
            'status' => $status,
            'freeze_transaction_id' => null,
            'release_transaction_id' => null,
            'approved_by' => null,
            'rejected_by' => null,
            'requested_at' => now(),
            'approved_at' => $status === 'paid' ? now() : null,
            'rejected_at' => null,
            'idempotency_key' => 'idem-' . $franchiseeId . '-' . strtoupper(substr(md5($status . $amount . microtime(true)), 0, 10)),
            'remark' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
