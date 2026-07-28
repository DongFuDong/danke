<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\ValueObjects;

use App\Modules\Wallet\Domain\DTO\AccountLedgerEntryDto;

interface LedgerStatisticCaliberInterface
{
    public function key(): string;

    public function label(): string;

    public function description(): string;

    public function supports(AccountLedgerEntryDto $entry): bool;
}
