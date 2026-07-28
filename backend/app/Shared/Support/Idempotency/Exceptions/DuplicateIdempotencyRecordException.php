<?php

declare(strict_types=1);

namespace App\Shared\Support\Idempotency\Exceptions;

use RuntimeException;

class DuplicateIdempotencyRecordException extends RuntimeException
{
}
