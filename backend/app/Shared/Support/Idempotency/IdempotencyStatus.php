<?php

declare(strict_types=1);

namespace App\Shared\Support\Idempotency;

final class IdempotencyStatus
{
    public const PROCESSING = 'processing';
    public const SUCCEEDED = 'succeeded';
    public const FAILED = 'failed';
    public const EXPIRED = 'expired';

    private function __construct()
    {
    }
}
