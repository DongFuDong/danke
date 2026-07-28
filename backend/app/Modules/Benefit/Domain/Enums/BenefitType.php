<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\Enums;

enum BenefitType: string
{
    case MEMBER_CARD = 'member_card';
    case TIME_CARD = 'time_card';
    case COUPON = 'coupon';
    case THIRD_PARTY_COUPON = 'third_party_coupon';
}
