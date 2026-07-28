<?php

declare(strict_types=1);

namespace App\Shared\Support\Lock;

use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use App\Shared\Support\Lock\DTO\LockHandleDto;
use App\Shared\Support\Lock\Exceptions\LockUnavailableException;
use Illuminate\Support\Str;

class LockService
{
    public function __construct(
        private readonly LockStoreInterface $lockStore,
    ) {
    }

    public function acquire(
        string $key,
        int $seconds,
        ?string $owner = null,
    ): ?LockHandleDto {
        $owner ??= (string) Str::uuid();

        if (! $this->lockStore->acquire($key, $seconds, $owner)) {
            return null;
        }

        $acquiredAt = new \DateTimeImmutable();

        return new LockHandleDto(
            key: $key,
            owner: $owner,
            seconds: $seconds,
            acquiredAt: $acquiredAt,
            expiresAt: $acquiredAt->modify(sprintf('+%d seconds', $seconds)),
        );
    }

    /**
     * @param  callable(LockHandleDto): mixed  $callback
     */
    public function withLock(
        string $key,
        int $seconds,
        callable $callback,
        ?string $owner = null,
    ): mixed {
        $handle = $this->acquire($key, $seconds, $owner);

        if ($handle === null) {
            throw LockUnavailableException::forKey($key);
        }

        try {
            return $callback($handle);
        } finally {
            $this->release($handle);
        }
    }

    public function release(LockHandleDto $handle): bool
    {
        return $this->lockStore->release($handle->key, $handle->owner);
    }

    public function forceRelease(string $key): void
    {
        $this->lockStore->forceRelease($key);
    }
}
