<?php

declare(strict_types=1);

namespace App\Shared\Support\Lock\Exceptions;

use RuntimeException;

class LockUnavailableException extends RuntimeException
{
    public static function forKey(string $key): self
    {
        return new self(sprintf(
            'Unable to acquire lock for key "%s".',
            $key
        ));
    }
}
