<?php

declare(strict_types=1);

namespace App\Shared\Support\Idempotency\Exceptions;

use RuntimeException;

class IdempotencyConflictException extends RuntimeException
{
    public static function forMismatchedRequest(
        string $scope,
        string $idempotencyKey
    ): self {
        return new self(sprintf(
            'Idempotency key conflict for scope "%s" and key "%s".',
            $scope,
            $idempotencyKey
        ));
    }
}
