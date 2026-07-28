<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Lock;

use App\Shared\Support\Lock\Contracts\LockStoreInterface;

class ArrayLockStore implements LockStoreInterface
{
    /**
     * @var array<string, array{owner: string, expires_at: int}>
     */
    private array $locks = [];

    public function acquire(string $key, int $seconds, string $owner): bool
    {
        $this->purgeExpired($key);

        if (isset($this->locks[$key])) {
            return false;
        }

        $this->locks[$key] = [
            'owner' => $owner,
            'expires_at' => time() + $seconds,
        ];

        return true;
    }

    public function release(string $key, string $owner): bool
    {
        $this->purgeExpired($key);

        if (($this->locks[$key]['owner'] ?? null) !== $owner) {
            return false;
        }

        unset($this->locks[$key]);

        return true;
    }

    public function forceRelease(string $key): void
    {
        unset($this->locks[$key]);
    }

    private function purgeExpired(string $key): void
    {
        if (isset($this->locks[$key]) && $this->locks[$key]['expires_at'] <= time()) {
            unset($this->locks[$key]);
        }
    }
}
