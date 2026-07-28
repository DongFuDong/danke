<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Enums;

enum RefundReviewDecision: string
{
    case APPROVE = 'approve';
    case REJECT = 'reject';
}
