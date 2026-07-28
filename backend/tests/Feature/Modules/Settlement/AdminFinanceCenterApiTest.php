<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Settlement;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminFinanceCenterApiTest extends TestCase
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
            '--path' => 'database/migrations/order',
            '--realpath' => false,
            '--force' => true,
        ]);

        Artisan::call('migrate', [
            '--path' => 'database/migrations/settlement',
            '--realpath' => false,
            '--force' => true,
        ]);

        Artisan::call('migrate', [
            '--path' => 'database/migrations/reconciliation',
            '--realpath' => false,
            '--force' => true,
        ]);

        Artisan::call('migrate', [
            '--path' => 'database/migrations/third_party',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_finance_center_overview_and_withdrawal_list_return_expected_metrics(): void
    {
        $this->withAdminToken();

        $franchiseeId = $this->insertFranchisee('Finance Alpha');
        $storeId = $this->insertStore($franchiseeId, 'Finance Store');
        $walletId = $this->insertWallet($franchiseeId, '320.00', '120.00', '30.00');

        $this->insertOrderAndSnapshot($storeId, 'ORD-1001', '188.00', '168.00', '20.00');
        $this->insertSettlementEntry($franchiseeId, $storeId, 'ORD-1001', 'posted', '168.00', '118.00', '10.00', '40.00');
        $this->insertWithdrawRequest($franchiseeId, $walletId, 'WR-1001', 'pending_review', '88.00', '2.00', '86.00');
        $this->insertDifference('DIFF-1001', 'withdraw');

        $overviewResponse = $this->getJson("/api/admin/finance-center/overview?store_id={$storeId}");
        $overviewResponse
            ->assertOk()
            ->assertJsonPath('data.summary_cards.store_actual_received_amount', '168.00')
            ->assertJsonPath('data.summary_cards.store_channel_paid_amount', '188.00')
            ->assertJsonPath('data.summary_cards.third_party_coupon_writeoff_amount', '20.00')
            ->assertJsonPath('data.summary_cards.reconciliation_difference_count', 1)
            ->assertJsonPath('data.amount_glossary.0.code', 'payment_amount')
            ->assertJsonPath('data.store_finance_rankings.0.store_name', 'Finance Store');

        $withdrawalsResponse = $this->getJson('/api/admin/finance-center/withdrawals?status=pending_review');
        $withdrawalsResponse
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.items.0.request_no', 'WR-1001')
            ->assertJsonPath('data.items.0.status_text', '待审核')
            ->assertJsonPath('data.items.0.available_actions.0', 'approve')
            ->assertJsonPath('data.items.0.available_actions.1', 'reject');
    }

    public function test_finance_center_withdrawal_rows_expose_expected_available_actions(): void
    {
        $this->withAdminToken();

        $franchiseeId = $this->insertFranchisee('Action Franchisee');
        $walletId = $this->insertWallet($franchiseeId, '400.00', '150.00', '20.00');

        $this->insertWithdrawRequest($franchiseeId, $walletId, 'WR-REVIEW', 'pending_review', '50.00', '1.00', '49.00');
        $this->insertWithdrawRequest($franchiseeId, $walletId, 'WR-RETRY', 'payout_failed', '60.00', '1.50', '58.50');

        $response = $this->getJson('/api/admin/finance-center/withdrawals');
        $response
            ->assertOk()
            ->assertJsonPath('data.meta.total', 2)
            ->assertJsonPath('data.items.0.request_no', 'WR-RETRY')
            ->assertJsonPath('data.items.0.available_actions.0', 'retry_payout')
            ->assertJsonPath('data.items.0.available_actions.1', 'reject')
            ->assertJsonPath('data.items.1.request_no', 'WR-REVIEW')
            ->assertJsonPath('data.items.1.available_actions.0', 'approve')
            ->assertJsonPath('data.items.1.available_actions.1', 'reject');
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
            'code' => 'STORE-' . substr(md5($name), 0, 6),
            'name' => $name,
            'status' => 'published',
            'open_status' => 'open',
            'primary_business_type' => 'general',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertWallet(int $franchiseeId, string $totalPostedAmount, string $availableBalance, string $frozenBalance): int
    {
        return (int) DB::table('franchisee_wallets')->insertGetId([
            'franchisee_id' => $franchiseeId,
            'wallet_type' => 'settlement',
            'opening_balance' => '0.00',
            'available_balance' => $availableBalance,
            'frozen_balance' => $frozenBalance,
            'total_posted_amount' => $totalPostedAmount,
            'total_withdrawn_amount' => '0.00',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertOrderAndSnapshot(
        int $storeId,
        string $orderNo,
        string $channelPaidAmount,
        string $paidAmount,
        string $benefitWriteoffAmount
    ): void {
        DB::table('orders')->insert([
            'order_no' => $orderNo,
            'store_id' => $storeId,
            'order_type' => 'reservation',
            'status' => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('order_amount_snapshots')->insert([
            'snapshot_no' => 'SNAP-' . $orderNo,
            'order_no' => $orderNo,
            'snapshot_type' => 'main_order',
            'channel_paid_amount' => $channelPaidAmount,
            'paid_amount' => $paidAmount,
            'coupon_amount' => '0.00',
            'benefit_writeoff_amount' => $benefitWriteoffAmount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertSettlementEntry(
        int $franchiseeId,
        int $storeId,
        string $orderNo,
        string $status,
        string $grossAmount,
        string $franchiseeAmount,
        string $agentAmount,
        string $platformAmount
    ): void {
        DB::table('settlement_entries')->insert([
            'entry_no' => 'SE-' . $orderNo,
            'franchisee_id' => $franchiseeId,
            'store_id' => $storeId,
            'order_no' => $orderNo,
            'entry_type' => 'order_income',
            'status' => $status,
            'gross_amount' => $grossAmount,
            'franchisee_amount' => $franchiseeAmount,
            'agent_amount' => $agentAmount,
            'platform_amount' => $platformAmount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertWithdrawRequest(
        int $franchiseeId,
        int $walletId,
        string $requestNo,
        string $status,
        string $amount,
        string $feeAmount,
        string $netAmount
    ): void {
        DB::table('withdraw_requests')->insert([
            'request_no' => $requestNo,
            'franchisee_id' => $franchiseeId,
            'wallet_id' => $walletId,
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
            'approved_at' => null,
            'rejected_at' => null,
            'idempotency_key' => 'idem-' . $requestNo,
            'remark' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertDifference(string $differenceNo, string $runType): void
    {
        DB::table('reconciliation_differences')->insert([
            'difference_no' => $differenceNo,
            'run_no' => 'RUN-' . $differenceNo,
            'run_type' => $runType,
            'business_key' => 'BK-' . $differenceNo,
            'difference_type' => 'amount_mismatch',
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
