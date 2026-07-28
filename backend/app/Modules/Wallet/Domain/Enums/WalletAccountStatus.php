<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\Enums;

enum WalletAccountStatus: string
{
    case ACTIVE = 'active';
    case FROZEN = 'frozen';
    case CLOSED = 'closed';
    case MERGED = 'merged';
}
