<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\Enums;

enum MerchantUserStatus: string
{
    case DRAFT = 'draft';
    case ACTIVE = 'active';
    case DISABLED = 'disabled';
    case LOCKED = 'locked';
}
