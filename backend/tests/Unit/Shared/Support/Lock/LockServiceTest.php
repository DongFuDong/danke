<?php

declare(strict_types=1);

namespace Tests\Unit\Shared\Support\Lock;

use App\Shared\Support\Lock\LockKey;
use App\Shared\Support\Lock\LockService;
use PHPUnit\Framework\TestCase;

class LockServiceTest extends TestCase
{
    public function test_lock_key_matches_booking_convention(): void
    {
        $lockKey = LockKey::bookingSlot(
            101,
            new \DateTimeImmutable('@1717236000'),
            new \DateTimeImmutable('@1717243200'),
        );

        $this->assertSame('booking:room:101:slot:1717236000:1717243200', $lockKey);
    }

    public function test_lock_can_be_reacquired_after_timeout(): void
    {
        $store = new InMemoryLockStore();
        $service = new LockService($store);
        $key = 'booking:room:101:slot:1717236000:1717243200';

        $firstHandle = $service->acquire($key, 5, 'owner-1');
        $this->assertNotNull($firstHandle);

        $secondHandle = $service->acquire($key, 5, 'owner-2');
        $this->assertNull($secondHandle);

        $store->travel(6);

        $thirdHandle = $service->acquire($key, 5, 'owner-3');
        $this->assertNotNull($thirdHandle);
        $this->assertSame('owner-3', $thirdHandle->owner);
    }
}
