<?php

declare(strict_types=1);

namespace App\Shared\Support\Lock\Contracts;

interface LockStoreInterface
{
    public function acquire(string $key, int $seconds, string $owner): bool;

    public function release(string $key, string $owner): bool;

    public function forceRelease(string $key): void;
}
