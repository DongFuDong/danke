<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\ValueObjects;

use App\Modules\Wallet\Domain\DTO\AccountLedgerEntryDto;

final readonly class WalletBalanceCaliber implements LedgerStatisticCaliberInterface
{
    public function key(): string
    {
        return 'wallet_balance';
    }

    public function label(): string
    {
        return 'Wallet Balance Caliber';
    }

    public function description(): string
    {
        return 'Entries that change member or settlement wallet balances.';
    }

    public function supports(AccountLedgerEntryDto $entry): bool
    {
        return in_array($this->key(), $entry->caliberKeys, true);
    }
}
