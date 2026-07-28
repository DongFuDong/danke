<?php

declare(strict_types=1);

namespace App\Modules\Room\Infrastructure\Lock;

use App\Shared\Support\Lock\Contracts\LockStoreInterface;

class LocalLockStore implements LockStoreInterface
{
    /**
     * @var array<string, string>
     */
    private array $locks = [];

    public function acquire(string $key, int $seconds, string $owner): bool
    {
        if (isset($this->locks[$key])) {
            return false;
        }

        $this->locks[$key] = $owner;

        return true;
    }

    public function release(string $key, string $owner): bool
    {
        if (($this->locks[$key] ?? null) !== $owner) {
            return false;
        }

        unset($this->locks[$key]);

        return true;
    }

    public function forceRelease(string $key): void
    {
        unset($this->locks[$key]);
    }
}
