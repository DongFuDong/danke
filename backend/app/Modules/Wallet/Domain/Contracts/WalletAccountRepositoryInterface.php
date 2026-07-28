<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\Contracts;

use App\Modules\Wallet\Domain\DTO\WalletAccountDto;

interface WalletAccountRepositoryInterface
{
    public function findByUserAndFranchisee(int $userId, int $franchiseeId): ?WalletAccountDto;

    public function create(WalletAccountDto $account): WalletAccountDto;

    public function updateSnapshot(WalletAccountDto $account): WalletAccountDto;
}
