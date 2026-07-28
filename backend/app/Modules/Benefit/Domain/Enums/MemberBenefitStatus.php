<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\Enums;

enum MemberBenefitStatus: string
{
    case ACTIVE = 'active';
    case LOCKED = 'locked';
    case USED_UP = 'used_up';
    case EXPIRED = 'expired';
    case VOIDED = 'voided';
}
