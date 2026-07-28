<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Domain\Enums;

enum ThirdPartyCouponActionType: string
{
    case VERIFY = 'VERIFY';
    case CONSUME = 'CONSUME';
    case QUERY = 'QUERY';
}
