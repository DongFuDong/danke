<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Infrastructure\Repositories;

use App\Modules\Wallet\Domain\Contracts\WalletAccountRepositoryInterface;
use App\Modules\Wallet\Domain\DTO\WalletAccountDto;
use App\Modules\Wallet\Domain\Enums\WalletAccountStatus;
use Illuminate\Support\Facades\DB;

class EloquentWalletAccountRepository implements WalletAccountRepositoryInterface
{
    public function findByUserAndFranchisee(int $userId, int $franchiseeId): ?WalletAccountDto
    {
        $record = DB::table('wallet_accounts')
            ->where('user_id', $userId)
            ->where('franchisee_id', $franchiseeId)
            ->first();

        if ($record === null) {
            return null;
        }

        return $this->mapRecord($record);
    }

    public function create(WalletAccountDto $account): WalletAccountDto
    {
        $id = (int) DB::table('wallet_accounts')->insertGetId([
            'user_id' => $account->userId,
            'franchisee_id' => $account->franchiseeId,
            'principal_balance' => $account->principalBalance,
            'gift_balance' => $account->giftBalance,
            'total_balance' => $account->totalBalance,
            'frozen_principal_balance' => $account->frozenPrincipalBalance,
            'frozen_gift_balance' => $account->frozenGiftBalance,
            'total_recharged_amount' => $account->totalRechargedAmount,
            'total_gift_amount' => $account->totalGiftAmount,
            'total_consumed_amount' => $account->totalConsumedAmount,
            'total_refunded_amount' => $account->totalRefundedAmount,
            'recharge_count' => $account->rechargeCount,
            'status' => $account->status->value,
            'legacy_balance_id' => $account->legacyBalanceId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new WalletAccountDto(
            id: $id,
            userId: $account->userId,
            franchiseeId: $account->franchiseeId,
            principalBalance: $account->principalBalance,
            giftBalance: $account->giftBalance,
            totalBalance: $account->totalBalance,
            frozenPrincipalBalance: $account->frozenPrincipalBalance,
            frozenGiftBalance: $account->frozenGiftBalance,
            totalRechargedAmount: $account->totalRechargedAmount,
            totalGiftAmount: $account->totalGiftAmount,
            totalConsumedAmount: $account->totalConsumedAmount,
            totalRefundedAmount: $account->totalRefundedAmount,
            rechargeCount: $account->rechargeCount,
            status: $account->status,
            legacyBalanceId: $account->legacyBalanceId,
        );
    }

    public function updateSnapshot(WalletAccountDto $account): WalletAccountDto
    {
        DB::table('wallet_accounts')
            ->where('id', $account->id)
            ->update([
                'principal_balance' => $account->principalBalance,
                'gift_balance' => $account->giftBalance,
                'total_balance' => $account->totalBalance,
                'frozen_principal_balance' => $account->frozenPrincipalBalance,
                'frozen_gift_balance' => $account->frozenGiftBalance,
                'total_recharged_amount' => $account->totalRechargedAmount,
                'total_gift_amount' => $account->totalGiftAmount,
                'total_consumed_amount' => $account->totalConsumedAmount,
                'total_refunded_amount' => $account->totalRefundedAmount,
                'recharge_count' => $account->rechargeCount,
                'status' => $account->status->value,
                'legacy_balance_id' => $account->legacyBalanceId,
                'updated_at' => now(),
            ]);

        return $account;
    }

    private function mapRecord(object $record): WalletAccountDto
    {
        return new WalletAccountDto(
            id: (int) $record->id,
            userId: (int) $record->user_id,
            franchiseeId: (int) $record->franchisee_id,
            principalBalance: (string) $record->principal_balance,
            giftBalance: (string) $record->gift_balance,
            totalBalance: (string) $record->total_balance,
            frozenPrincipalBalance: (string) $record->frozen_principal_balance,
            frozenGiftBalance: (string) $record->frozen_gift_balance,
            totalRechargedAmount: (string) $record->total_recharged_amount,
            totalGiftAmount: (string) $record->total_gift_amount,
            totalConsumedAmount: (string) $record->total_consumed_amount,
            totalRefundedAmount: (string) $record->total_refunded_amount,
            rechargeCount: (int) $record->recharge_count,
            status: WalletAccountStatus::from((string) $record->status),
            legacyBalanceId: $record->legacy_balance_id !== null ? (int) $record->legacy_balance_id : null,
        );
    }
}
