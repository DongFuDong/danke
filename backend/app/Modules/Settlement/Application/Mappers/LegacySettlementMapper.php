<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Mappers;

class LegacySettlementMapper
{
    /**
     * @param array<string, mixed> $legacyComRow
     * @return array<string, mixed>
     */
    public function mapHyCom(array $legacyComRow): array
    {
        return [
            'legacy_table' => 'hy_com',
            'franchisee' => [
                'legacy_com_id' => $legacyComRow['id'] ?? null,
                'name' => $legacyComRow['com_name'] ?? null,
                'status' => ($legacyComRow['status'] ?? 0) ? 'active' : 'disabled',
            ],
            'agent_relation' => [
                'parent_franchisee_id' => $legacyComRow['agent_id'] ?? null,
                'child_franchisee_id' => $legacyComRow['id'] ?? null,
            ],
            'settlement_rule' => [
                'franchisee_rate' => $legacyComRow['sell_ratio'] ?? null,
                'agent_rate' => $legacyComRow['agent_sell_ratio'] ?? null,
                'withdraw_fee_ratio' => $legacyComRow['withdraw_ratio'] ?? null,
                'agent_withdraw_fee_ratio' => $legacyComRow['agent_withdraw_ratio'] ?? null,
            ],
            'franchisee_wallet' => [
                'opening_balance' => $legacyComRow['balance'] ?? null,
                'opening_agent_balance' => $legacyComRow['agent_balance'] ?? null,
            ],
            'notes' => [
                'hy_com must be split into franchisee truth, agent relation, settlement rules, and settlement wallets.',
                'Order modules must stop reading or writing hy_com.balance and hy_com.agent_balance directly.',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $legacyBalanceRow
     * @return array<string, mixed>
     */
    public function mapHyComBalance(array $legacyBalanceRow): array
    {
        return [
            'legacy_table' => 'hy_com_balance',
            'target_table' => 'franchisee_wallet_transactions',
            'transaction_no' => $legacyBalanceRow['order_no'] ?? $legacyBalanceRow['id'] ?? null,
            'franchisee_id' => $legacyBalanceRow['com_id'] ?? null,
            'wallet_type' => ($legacyBalanceRow['is_agent'] ?? 0) ? 'agent' : 'settlement',
            'amount' => $legacyBalanceRow['money'] ?? $legacyBalanceRow['number'] ?? null,
            'remark' => $legacyBalanceRow['remark'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $legacyCommissionRow
     * @return array<string, mixed>
     */
    public function mapHyComCommission(array $legacyCommissionRow): array
    {
        return [
            'legacy_table' => 'hy_com_commission',
            'target_table' => 'settlement_entries',
            'entry_no' => $legacyCommissionRow['order_no'] ?? $legacyCommissionRow['id'] ?? null,
            'franchisee_id' => $legacyCommissionRow['com_id'] ?? null,
            'agent_franchisee_id' => $legacyCommissionRow['agent_id'] ?? null,
            'gross_amount' => $legacyCommissionRow['order_money'] ?? null,
            'entry_amount' => $legacyCommissionRow['money'] ?? null,
            'status' => $legacyCommissionRow['status'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $legacyWithdrawRow
     * @return array<string, mixed>
     */
    public function mapHyComWithdraw(array $legacyWithdrawRow): array
    {
        return [
            'legacy_table' => 'hy_com_withdraw',
            'withdraw_request' => [
                'request_no' => $legacyWithdrawRow['partner_trade_no'] ?? $legacyWithdrawRow['id'] ?? null,
                'franchisee_id' => $legacyWithdrawRow['com_id'] ?? null,
                'amount' => $legacyWithdrawRow['money'] ?? null,
                'fee_amount' => $legacyWithdrawRow['fee'] ?? null,
                'net_amount' => $legacyWithdrawRow['arrival_money'] ?? null,
                'status' => $legacyWithdrawRow['status'] ?? null,
            ],
            'withdraw_payout_record' => [
                'external_trade_no' => $legacyWithdrawRow['payment_no'] ?? null,
                'channel_account' => $legacyWithdrawRow['account'] ?? null,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $legacyStaffStoreRow
     * @return array<string, mixed>
     */
    public function mapHyStaffStoreRate(array $legacyStaffStoreRow): array
    {
        return [
            'legacy_table' => 'hy_staff_store',
            'target_table' => 'settlement_rule_versions',
            'agent_rate' => $legacyStaffStoreRow['rate'] ?? null,
            'legacy_staff_id' => $legacyStaffStoreRow['staff_id'] ?? null,
            'store_id' => $legacyStaffStoreRow['store_id'] ?? null,
            'notes' => [
                'hy_staff_store.rate must migrate into settlement rules, not stay coupled to permission scope rows.',
            ],
        ];
    }
}
