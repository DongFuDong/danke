<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\Contracts;

use App\Modules\Wallet\Domain\DTO\WalletTransactionDto;

interface WalletTransactionRepositoryInterface
{
    public function findByIdempotencyKey(string $idempotencyKey): ?WalletTransactionDto;

    public function create(WalletTransactionDto $transaction): WalletTransactionDto;
}
