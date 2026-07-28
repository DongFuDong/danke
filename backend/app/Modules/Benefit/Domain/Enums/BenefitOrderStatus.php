<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Domain\Enums;

enum BenefitOrderStatus: string
{
    case DRAFT = 'draft';
    case WAIT_PAY = 'wait_pay';
    case PAID = 'paid';
    case GRANTED = 'granted';
    case CANCELED = 'canceled';
}
