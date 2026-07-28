<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\Enums;

enum WalletTransactionDirection: string
{
    case CREDIT = 'credit';
    case DEBIT = 'debit';
}
