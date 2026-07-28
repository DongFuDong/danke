<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

use App\Shared\Support\Lock\DTO\LockHandleDto;
use App\Shared\Support\Lock\LockKey;
use App\Shared\Support\Lock\LockService;

class BookingLockExampleService
{
    public function __construct(
        private readonly LockService $lockService,
    ) {
    }

    /**
     * @param  callable(LockHandleDto): mixed  $processor
     */
    public function submitReservation(
        int $roomId,
        \DateTimeImmutable $startAt,
        \DateTimeImmutable $endAt,
        callable $processor,
        int $lockSeconds = 10,
    ): array {
        $lockKey = LockKey::bookingSlot($roomId, $startAt, $endAt);

        $result = $this->lockService->withLock(
            key: $lockKey,
            seconds: $lockSeconds,
            callback: $processor,
        );

        return [
            'lock_key' => $lockKey,
            'lock_seconds' => $lockSeconds,
            'result' => $result,
        ];
    }
}
