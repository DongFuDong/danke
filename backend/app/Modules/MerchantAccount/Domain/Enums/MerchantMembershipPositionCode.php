<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\Enums;

enum MerchantMembershipPositionCode: string
{
    case STORE_MANAGER = 'store_manager';
    case STAFF = 'staff';
    case CLEANER = 'cleaner';
    case AGENT_ADMIN = 'agent_admin';
}
