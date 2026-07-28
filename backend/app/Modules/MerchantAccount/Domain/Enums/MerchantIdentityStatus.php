<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\Enums;

enum MerchantIdentityStatus: string
{
    case ACTIVE = 'active';
    case UNBOUND = 'unbound';
    case DISABLED = 'disabled';
}
