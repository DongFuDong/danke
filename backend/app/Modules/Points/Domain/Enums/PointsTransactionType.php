<?php

declare(strict_types=1);

namespace App\Modules\Points\Domain\Enums;

enum PointsTransactionType: string
{
    case SIGN_IN = 'sign_in';
    case ORDER_REWARD = 'order_reward';
    case SHARE_REWARD = 'share_reward';
    case REDEEM = 'redeem';
    case MANUAL_ADJUST = 'manual_adjust';
    case EXPIRE = 'expire';
    case REVERSAL = 'reversal';
}
