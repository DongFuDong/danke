<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain\Contracts;

use App\Modules\Booking\Domain\Entities\BookingLock;

interface BookingLockRepository
{
    /**
     * @param array<string, mixed> $criteria
     * @return list<BookingLock>
     */
    public function queryActiveLocks(array $criteria = []): array;

    public function findByLockNo(string $lockNo): ?BookingLock;

    public function findByReservationNo(string $reservationNo): ?BookingLock;

    public function findByIdempotencyKey(string $idempotencyKey): ?BookingLock;

    /**
     * @return list<BookingLock>
     */
    public function queryOverlappingActiveLocks(
        int $roomId,
        \DateTimeImmutable $startAt,
        \DateTimeImmutable $endAt,
        ?string $excludeLockNo = null,
    ): array;

    public function save(BookingLock $bookingLock): BookingLock;

    /**
     * @return list<BookingLock>
     */
    public function expireDueLocks(\DateTimeImmutable $now): array;

    public function releaseByReservationNo(string $reservationNo): void;
}
