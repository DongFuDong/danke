<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\ValueObjects;

use App\Modules\Wallet\Domain\DTO\AccountLedgerEntryDto;

final readonly class FinancialArrivalCaliber implements LedgerStatisticCaliberInterface
{
    public function key(): string
    {
        return 'financial_arrival';
    }

    public function label(): string
    {
        return 'Financial Arrival Caliber';
    }

    public function description(): string
    {
        return 'Entries used for finance-side arrival and payout tracking.';
    }

    public function supports(AccountLedgerEntryDto $entry): bool
    {
        return in_array($this->key(), $entry->caliberKeys, true);
    }
}
