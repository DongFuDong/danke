<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Enums;

enum PaymentProcessStage: string
{
    case INGRESSED = 'ingressed';
    case PARSED = 'parsed';
    case SIGNATURE_VERIFIED = 'signature_verified';
    case AMOUNT_VERIFIED = 'amount_verified';
    case ORDER_VERIFIED = 'order_verified';
    case STATUS_VERIFIED = 'status_verified';
    case IDEMPOTENCY_LOCKED = 'idempotency_locked';
    case EVENT_PUBLISHED = 'event_published';
    case RECONCILE_QUEUED = 'reconcile_queued';
    case MANUAL_ACTION_REQUIRED = 'manual_action_required';
    case COMPLETED = 'completed';
    case REPLAYED = 'replayed';
}
