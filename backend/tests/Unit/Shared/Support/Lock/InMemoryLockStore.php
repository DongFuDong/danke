<?php

declare(strict_types=1);

namespace Tests\Unit\Shared\Support\Lock;

use App\Shared\Support\Lock\Contracts\LockStoreInterface;

final class InMemoryLockStore implements LockStoreInterface
{
    /**
     * @var array<string, array{owner: string, expires_at: int}>
     */
    private array $locks = [];

    private int $now = 0;

    public function acquire(string $key, int $seconds, string $owner): bool
    {
        $this->purgeExpired($key);

        if (isset($this->locks[$key])) {
            return false;
        }

        $this->locks[$key] = [
            'owner' => $owner,
            'expires_at' => $this->now + $seconds,
        ];

        return true;
    }

    public function release(string $key, string $owner): bool
    {
        $this->purgeExpired($key);

        if (! isset($this->locks[$key]) || $this->locks[$key]['owner'] !== $owner) {
            return false;
        }

        unset($this->locks[$key]);

        return true;
    }

    public function forceRelease(string $key): void
    {
        unset($this->locks[$key]);
    }

    public function travel(int $seconds): void
    {
        $this->now += $seconds;
    }

    private function purgeExpired(string $key): void
    {
        if (isset($this->locks[$key]) && $this->locks[$key]['expires_at'] <= $this->now) {
            unset($this->locks[$key]);
        }
    }
}
