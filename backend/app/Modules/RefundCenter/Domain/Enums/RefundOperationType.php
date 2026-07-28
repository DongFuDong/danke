<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Enums;

enum RefundOperationType: string
{
    case REQUEST = 'request';
    case REVIEW = 'review';
    case EXECUTE = 'execute';
    case MANUAL_SUCCEEDED = 'manual_succeeded';
    case REPLAY = 'replay';
    case EVIDENCE = 'evidence';
    case NOTE = 'note';
}
