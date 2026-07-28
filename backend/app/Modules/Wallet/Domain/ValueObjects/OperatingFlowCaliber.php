<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\ValueObjects;

use App\Modules\Wallet\Domain\DTO\AccountLedgerEntryDto;

final readonly class OperatingFlowCaliber implements LedgerStatisticCaliberInterface
{
    public function key(): string
    {
        return 'operating_flow';
    }

    public function label(): string
    {
        return 'Operating Flow Caliber';
    }

    public function description(): string
    {
        return 'Entries used for business-side turnover and operation flow statistics.';
    }

    public function supports(AccountLedgerEntryDto $entry): bool
    {
        return in_array($this->key(), $entry->caliberKeys, true);
    }
}
