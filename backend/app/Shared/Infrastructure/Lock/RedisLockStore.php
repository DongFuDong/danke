<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Lock;

use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use Illuminate\Contracts\Cache\Factory as CacheFactory;

class RedisLockStore implements LockStoreInterface
{
    public function __construct(
        private readonly CacheFactory $cacheFactory,
        private readonly string $storeName = 'redis',
    ) {
    }

    public function acquire(string $key, int $seconds, string $owner): bool
    {
        return $this->cacheStore()->lock($key, $seconds, $owner)->get();
    }

    public function release(string $key, string $owner): bool
    {
        return $this->cacheStore()->restoreLock($key, $owner)->release();
    }

    public function forceRelease(string $key): void
    {
        $this->cacheStore()->lock($key, 0)->forceRelease();
    }

    private function cacheStore(): \Illuminate\Contracts\Cache\Repository
    {
        return $this->cacheFactory->store($this->storeName);
    }
}
