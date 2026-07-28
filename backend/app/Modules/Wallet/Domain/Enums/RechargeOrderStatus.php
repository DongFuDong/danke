<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\Enums;

enum RechargeOrderStatus: string
{
    case CREATED = 'created';
    case WAIT_PAY = 'wait_pay';
    case PAID = 'paid';
    case CLOSED = 'closed';
    case REFUNDING = 'refunding';
    case REFUNDED = 'refunded';
}
