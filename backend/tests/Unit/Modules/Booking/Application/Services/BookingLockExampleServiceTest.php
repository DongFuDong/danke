<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Application\Services;

use App\Modules\Booking\Application\Services\BookingLockExampleService;
use App\Shared\Support\Lock\Exceptions\LockUnavailableException;
use App\Shared\Support\Lock\LockService;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Shared\Support\Lock\InMemoryLockStore;

class BookingLockExampleServiceTest extends TestCase
{
    public function test_duplicate_booking_submission_is_rejected_while_lock_is_held(): void
    {
        $service = new BookingLockExampleService(
            new LockService(new InMemoryLockStore())
        );

        $startAt = new \DateTimeImmutable('2026-06-02 20:00:00');
        $endAt = new \DateTimeImmutable('2026-06-02 22:00:00');

        $result = $service->submitReservation(
            roomId: 101,
            startAt: $startAt,
            endAt: $endAt,
            processor: function () use ($service, $startAt, $endAt): array {
                try {
                    $service->submitReservation(
                        roomId: 101,
                        startAt: $startAt,
                        endAt: $endAt,
                        processor: fn () => ['message' => 'should not run'],
                    );

                    $this->fail('Expected duplicate reservation submission to be rejected.');
                } catch (LockUnavailableException $exception) {
                    $this->assertStringContainsString('booking:room:101:slot', $exception->getMessage());
                }

                return ['message' => 'first submission accepted'];
            }
        );

        $this->assertStringStartsWith('booking:room:101:slot:', $result['lock_key']);
        $this->assertSame(['message' => 'first submission accepted'], $result['result']);

        $retry = $service->submitReservation(
            roomId: 101,
            startAt: $startAt,
            endAt: $endAt,
            processor: fn () => ['message' => 'second submission after release accepted'],
        );

        $this->assertSame(
            ['message' => 'second submission after release accepted'],
            $retry['result']
        );
    }
}
