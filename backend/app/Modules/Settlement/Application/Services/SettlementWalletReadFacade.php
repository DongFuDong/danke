<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

class SettlementWalletReadFacade
{
    public function __construct(
        private readonly SettlementWalletService $settlementWalletService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function merchantWalletSnapshot(int $franchiseeId): array
    {
        return $this->snapshot($franchiseeId, 'MerchantWallet');
    }

    /**
     * @return array<string, mixed>
     */
    public function agentWalletSnapshot(int $franchiseeId): array
    {
        return $this->snapshot($franchiseeId, 'AgentWallet');
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(int $franchiseeId, string $legacyWalletCode): array
    {
        $walletType = $this->mapLegacyWalletCode($legacyWalletCode);
        $snapshot = $this->settlementWalletService->snapshot($franchiseeId, $walletType);

        return [
            'storage_table' => 'franchisee_wallets',
            'transaction_table' => 'franchisee_wallet_transactions',
            'legacy_wallet_code' => $legacyWalletCode,
            'wallet_type' => $walletType,
            'franchisee_id' => $franchiseeId,
            'available_balance' => (string) ($snapshot['available_balance'] ?? '0.00'),
            'frozen_balance' => (string) ($snapshot['frozen_balance'] ?? '0.00'),
            'status' => (string) ($snapshot['status'] ?? 'active'),
            'separate_from_member_wallet_transactions' => (bool) ($snapshot['separate_from_member_wallet_transactions'] ?? true),
        ];
    }

    private function mapLegacyWalletCode(string $legacyWalletCode): string
    {
        return match ($legacyWalletCode) {
            'AgentWallet', 'agent', 'agent_wallet' => 'agent',
            default => 'settlement',
        };
    }
}
