<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\Enums;

enum MerchantSessionStatus: string
{
    case ACTIVE = 'active';
    case REVOKED = 'revoked';
    case REPLACED = 'replaced';
    case EXPIRED = 'expired';
}
