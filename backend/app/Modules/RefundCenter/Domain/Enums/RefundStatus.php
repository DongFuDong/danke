<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\Enums;

enum RefundStatus: string
{
    case PENDING_REQUEST = 'pending_request';
    case PENDING_REVIEW = 'pending_review';
    case APPROVED = 'approved';
    case PROCESSING = 'processing';
    case PARTIALLY_SUCCEEDED = 'partially_succeeded';
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';
    case REJECTED = 'rejected';
    case CLOSED = 'closed';
    case MANUAL_PROCESSING = 'manual_processing';
}
