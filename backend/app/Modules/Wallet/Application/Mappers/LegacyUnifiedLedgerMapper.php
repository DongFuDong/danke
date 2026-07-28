<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Application\Mappers;

use App\Modules\Settlement\Application\Mappers\LegacySettlementMapper;

class LegacyUnifiedLedgerMapper
{
    public function __construct(
        private readonly ?LegacySettlementMapper $legacySettlementMapper = null,
    ) {
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function tableRelations(): array
    {
        return [
            'balance' => [
                'legacy_tables' => ['balance', 'hy_balance'],
                'target_tables' => ['wallet_accounts'],
                'notes' => [
                    'Legacy member wallet account truth migrates into wallet_accounts.',
                    'Principal and gift balances remain split.',
                ],
            ],
            'member_balance' => [
                'legacy_tables' => ['member_balance', 'hy_member_balance'],
                'target_tables' => ['wallet_transactions'],
                'notes' => [
                    'Legacy member wallet flow migrates into append-only wallet_transactions.',
                ],
            ],
            'balance_detail' => [
                'legacy_tables' => ['balance_detail'],
                'target_tables' => ['account_ledger_entries'],
                'notes' => [
                    'balance_detail becomes a read-model lineage input only, not wallet truth.',
                ],
            ],
            'com_balance' => [
                'legacy_tables' => ['com_balance', 'hy_com_balance'],
                'target_tables' => ['franchisee_wallet_transactions'],
                'notes' => [
                    'Franchisee wallet transactions stay isolated from member wallet transactions.',
                ],
            ],
            'com_commission' => [
                'legacy_tables' => ['com_commission', 'hy_com_commission'],
                'target_tables' => ['settlement_entries', 'account_ledger_entries'],
                'notes' => [
                    'Commission settlement facts can be projected into unified ledger views.',
                ],
            ],
            'com_withdraw' => [
                'legacy_tables' => ['com_withdraw', 'hy_com_withdraw'],
                'target_tables' => ['withdraw_requests', 'withdraw_payout_records', 'account_ledger_entries'],
                'notes' => [
                    'Withdraw request lifecycle migrates into settlement withdrawal tables and unified ledger projection.',
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $legacyBalanceRow
     * @return array<string, mixed>
     */
    public function mapBalanceRow(array $legacyBalanceRow): array
    {
        return [
            'legacy_table' => 'balance',
            'target_table' => 'wallet_accounts',
            'wallet_account' => [
                'legacy_balance_id' => $legacyBalanceRow['id'] ?? null,
                'user_id' => $legacyBalanceRow['member_id'] ?? null,
                'franchisee_id' => $legacyBalanceRow['com_id'] ?? null,
                'principal_balance' => $legacyBalanceRow['balance'] ?? null,
                'gift_balance' => $legacyBalanceRow['gift_balance'] ?? null,
            ],
            'notes' => [
                'Old balance truth must stop being updated directly after migration cutover.',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $legacyMemberBalanceRow
     * @return array<string, mixed>
     */
    public function mapMemberBalanceRow(array $legacyMemberBalanceRow): array
    {
        return [
            'legacy_table' => 'member_balance',
            'target_table' => 'wallet_transactions',
            'transaction_no' => $legacyMemberBalanceRow['order_no'] ?? $legacyMemberBalanceRow['id'] ?? null,
            'wallet_account_id' => $legacyMemberBalanceRow['balance_id'] ?? null,
            'user_id' => $legacyMemberBalanceRow['member_id'] ?? null,
            'franchisee_id' => $legacyMemberBalanceRow['com_id'] ?? null,
            'legacy_transaction_type' => $legacyMemberBalanceRow['cate'] ?? null,
            'amount' => $legacyMemberBalanceRow['number'] ?? null,
            'before_balance' => $legacyMemberBalanceRow['old'] ?? null,
            'after_balance' => $legacyMemberBalanceRow['surplus'] ?? null,
            'notes' => [
                'cate semantics are unstable and need explicit replay rules before bulk migration.',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $legacyBalanceDetailRow
     * @return array<string, mixed>
     */
    public function mapBalanceDetailRow(array $legacyBalanceDetailRow): array
    {
        return [
            'legacy_table' => 'balance_detail',
            'target_table' => 'account_ledger_entries',
            'projection_only' => true,
            'entry_no' => $legacyBalanceDetailRow['order_no'] ?? $legacyBalanceDetailRow['id'] ?? null,
            'franchisee_id' => $legacyBalanceDetailRow['com_id'] ?? null,
            'user_id' => $legacyBalanceDetailRow['member_id'] ?? null,
            'amount' => $legacyBalanceDetailRow['money'] ?? $legacyBalanceDetailRow['number'] ?? null,
            'remark' => $legacyBalanceDetailRow['remark'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $legacyComBalanceRow
     * @return array<string, mixed>
     */
    public function mapComBalanceRow(array $legacyComBalanceRow): array
    {
        return $this->settlementMapper()->mapHyComBalance($legacyComBalanceRow);
    }

    /**
     * @param array<string, mixed> $legacyComCommissionRow
     * @return array<string, mixed>
     */
    public function mapComCommissionRow(array $legacyComCommissionRow): array
    {
        return $this->settlementMapper()->mapHyComCommission($legacyComCommissionRow);
    }

    /**
     * @param array<string, mixed> $legacyComWithdrawRow
     * @return array<string, mixed>
     */
    public function mapComWithdrawRow(array $legacyComWithdrawRow): array
    {
        return $this->settlementMapper()->mapHyComWithdraw($legacyComWithdrawRow);
    }

    private function settlementMapper(): LegacySettlementMapper
    {
        return $this->legacySettlementMapper ?? new LegacySettlementMapper();
    }
}
