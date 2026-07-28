<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Enums;

enum PaymentCompensationStatus: string
{
    case NOT_REQUIRED = 'not_required';
    case PENDING = 'pending';
    case REPLAY_PENDING = 'replay_pending';
    case REPLAYED = 'replayed';
    case FAILED = 'failed';
}
