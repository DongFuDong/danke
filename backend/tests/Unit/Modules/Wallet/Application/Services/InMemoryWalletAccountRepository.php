<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Wallet\Application\Services;

use App\Modules\Wallet\Domain\Contracts\WalletAccountRepositoryInterface;
use App\Modules\Wallet\Domain\DTO\WalletAccountDto;

class InMemoryWalletAccountRepository implements WalletAccountRepositoryInterface
{
    /**
     * @var array<string, WalletAccountDto>
     */
    private array $accounts = [];

    private int $nextId = 1;

    public function findByUserAndFranchisee(int $userId, int $franchiseeId): ?WalletAccountDto
    {
        return $this->accounts[$this->key($userId, $franchiseeId)] ?? null;
    }

    public function create(WalletAccountDto $account): WalletAccountDto
    {
        $persisted = new WalletAccountDto(
            id: $this->nextId++,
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

        $this->accounts[$this->key($persisted->userId, $persisted->franchiseeId)] = $persisted;

        return $persisted;
    }

    public function updateSnapshot(WalletAccountDto $account): WalletAccountDto
    {
        $this->accounts[$this->key($account->userId, $account->franchiseeId)] = $account;

        return $account;
    }

    private function key(int $userId, int $franchiseeId): string
    {
        return sprintf('%d:%d', $userId, $franchiseeId);
    }
}
