<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Application\Services;

use App\Modules\Wallet\Domain\Contracts\WalletAccountRepositoryInterface;
use App\Modules\Wallet\Domain\DTO\WalletAccountDto;

class WalletAccountService
{
    public function __construct(
        private readonly WalletAccountRepositoryInterface $walletAccountRepository,
    ) {
    }

    public function getOrCreateAccount(int $userId, int $franchiseeId): WalletAccountDto
    {
        $existing = $this->walletAccountRepository->findByUserAndFranchisee(
            $userId,
            $franchiseeId,
        );

        if ($existing !== null) {
            return $existing;
        }

        return $this->walletAccountRepository->create(
            new WalletAccountDto(
                id: null,
                userId: $userId,
                franchiseeId: $franchiseeId,
            )
        );
    }

    public function findAccount(int $userId, int $franchiseeId): ?WalletAccountDto
    {
        return $this->walletAccountRepository->findByUserAndFranchisee(
            $userId,
            $franchiseeId,
        );
    }
}
