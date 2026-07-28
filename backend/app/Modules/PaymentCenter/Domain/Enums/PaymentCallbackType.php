<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Enums;

enum PaymentCallbackType: string
{
    case PAYMENT = 'payment';
    case REFUND = 'refund';
}
