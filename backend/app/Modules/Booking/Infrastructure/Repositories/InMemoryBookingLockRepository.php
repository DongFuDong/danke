<?php

declare(strict_types=1);

namespace App\Modules\Booking\Infrastructure\Repositories;

use App\Modules\Booking\Domain\Contracts\BookingLockRepository;
use App\Modules\Booking\Domain\Entities\BookingLock;
use App\Modules\Booking\Domain\Enums\BookingLockStatus;
use DateTimeImmutable;

class InMemoryBookingLockRepository implements BookingLockRepository
{
    /**
     * @var array<string, BookingLock>
     */
    private array $locks = [];

    private int $nextId = 1;

    public function queryActiveLocks(array $criteria = []): array
    {
        $locks = array_filter(
            $this->locks,
            fn (BookingLock $lock): bool => in_array($lock->status, BookingLockStatus::active(), true)
        );

        if (isset($criteria['room_id'])) {
            $roomId = (int) $criteria['room_id'];
            $locks = array_filter($locks, fn (BookingLock $lock): bool => $lock->roomId === $roomId);
        }

        if (isset($criteria['reservation_no'])) {
            $reservationNo = (string) $criteria['reservation_no'];
            $locks = array_filter($locks, fn (BookingLock $lock): bool => $lock->reservationNo === $reservationNo);
        }

        if (isset($criteria['source_no'])) {
            $sourceNo = (string) $criteria['source_no'];
            $locks = array_filter($locks, fn (BookingLock $lock): bool => $lock->sourceNo === $sourceNo);
        }

        if (isset($criteria['lock_no'])) {
            $lockNo = (string) $criteria['lock_no'];
            $locks = array_filter($locks, fn (BookingLock $lock): bool => $lock->lockNo === $lockNo);
        }

        if (isset($criteria['start_before'])) {
            $startBefore = $this->normalizeDateTime($criteria['start_before']);
            $locks = array_filter($locks, fn (BookingLock $lock): bool => $lock->blockStartAt < $startBefore);
        }

        if (isset($criteria['end_after'])) {
            $endAfter = $this->normalizeDateTime($criteria['end_after']);
            $locks = array_filter($locks, fn (BookingLock $lock): bool => $lock->blockEndAt > $endAfter);
        }

        return array_values($locks);
    }

    public function findByLockNo(string $lockNo): ?BookingLock
    {
        return $this->locks[$lockNo] ?? null;
    }

    public function findByReservationNo(string $reservationNo): ?BookingLock
    {
        $matches = array_values(array_filter(
            $this->locks,
            fn (BookingLock $lock): bool => $lock->reservationNo === $reservationNo
        ));

        if ($matches === []) {
            return null;
        }

        usort($matches, static fn (BookingLock $left, BookingLock $right): int => ($right->id ?? 0) <=> ($left->id ?? 0));

        return $matches[0];
    }

    public function findByIdempotencyKey(string $idempotencyKey): ?BookingLock
    {
        foreach ($this->locks as $lock) {
            if ($lock->idempotencyKey === $idempotencyKey) {
                return $lock;
            }
        }

        return null;
    }

    public function queryOverlappingActiveLocks(
        int $roomId,
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        ?string $excludeLockNo = null,
    ): array {
        $locks = array_filter(
            $this->locks,
            function (BookingLock $lock) use ($roomId, $startAt, $endAt, $excludeLockNo): bool {
                if ($lock->roomId !== $roomId) {
                    return false;
                }

                if ($excludeLockNo !== null && $lock->lockNo === $excludeLockNo) {
                    return false;
                }

                if (! in_array($lock->status, BookingLockStatus::active(), true)) {
                    return false;
                }

                return $lock->blockStartAt < $endAt && $lock->blockEndAt > $startAt;
            }
        );

        usort($locks, static fn (BookingLock $left, BookingLock $right): int => ($left->id ?? 0) <=> ($right->id ?? 0));

        return array_values($locks);
    }

    public function save(BookingLock $bookingLock): BookingLock
    {
        $saved = new BookingLock(
            id: $bookingLock->id ?? $this->nextId++,
            lockNo: $bookingLock->lockNo,
            lockKey: $bookingLock->lockKey,
            reservationNo: $bookingLock->reservationNo,
            sourceNo: $bookingLock->sourceNo,
            promotedOrderNo: $bookingLock->promotedOrderNo,
            storeId: $bookingLock->storeId,
            roomId: $bookingLock->roomId,
            status: $bookingLock->status,
            lockType: $bookingLock->lockType,
            activeToken: $bookingLock->activeToken,
            idempotencyKey: $bookingLock->idempotencyKey,
            blockStartAt: $bookingLock->blockStartAt,
            blockEndAt: $bookingLock->blockEndAt,
            holdExpiresAt: $bookingLock->holdExpiresAt,
            confirmedAt: $bookingLock->confirmedAt,
            releasedAt: $bookingLock->releasedAt,
            cleaningBufferMinutes: $bookingLock->cleaningBufferMinutes,
            source: $bookingLock->source,
            meta: $bookingLock->meta,
        );

        $this->locks[$saved->lockNo] = $saved;

        return $saved;
    }

    public function expireDueLocks(DateTimeImmutable $now): array
    {
        $expiredLocks = [];

        foreach ($this->locks as $lockNo => $lock) {
            if (
                $lock->status === BookingLockStatus::HELD
                && $lock->holdExpiresAt !== null
                && $lock->holdExpiresAt <= $now
            ) {
                $expired = new BookingLock(
                    id: $lock->id,
                    lockNo: $lock->lockNo,
                    lockKey: $lock->lockKey,
                    reservationNo: $lock->reservationNo,
                    sourceNo: $lock->sourceNo,
                    promotedOrderNo: $lock->promotedOrderNo,
                    storeId: $lock->storeId,
                    roomId: $lock->roomId,
                    status: BookingLockStatus::EXPIRED,
                    lockType: $lock->lockType,
                    activeToken: $lock->activeToken,
                    idempotencyKey: $lock->idempotencyKey,
                    blockStartAt: $lock->blockStartAt,
                    blockEndAt: $lock->blockEndAt,
                    holdExpiresAt: $lock->holdExpiresAt,
                    confirmedAt: $lock->confirmedAt,
                    releasedAt: $now,
                    cleaningBufferMinutes: $lock->cleaningBufferMinutes,
                    source: $lock->source,
                    meta: $lock->meta,
                );

                $this->locks[$lockNo] = $expired;
                $expiredLocks[] = $expired;
            }
        }

        return $expiredLocks;
    }

    public function releaseByReservationNo(string $reservationNo): void
    {
        foreach ($this->locks as $lockNo => $lock) {
            if (
                $lock->reservationNo === $reservationNo
                && in_array($lock->status, BookingLockStatus::active(), true)
            ) {
                $this->locks[$lockNo] = new BookingLock(
                    id: $lock->id,
                    lockNo: $lock->lockNo,
                    lockKey: $lock->lockKey,
                    reservationNo: $lock->reservationNo,
                    sourceNo: $lock->sourceNo,
                    promotedOrderNo: $lock->promotedOrderNo,
                    storeId: $lock->storeId,
                    roomId: $lock->roomId,
                    status: BookingLockStatus::RELEASED,
                    lockType: $lock->lockType,
                    activeToken: $lock->activeToken,
                    idempotencyKey: $lock->idempotencyKey,
                    blockStartAt: $lock->blockStartAt,
                    blockEndAt: $lock->blockEndAt,
                    holdExpiresAt: $lock->holdExpiresAt,
                    confirmedAt: $lock->confirmedAt,
                    releasedAt: new DateTimeImmutable(),
                    cleaningBufferMinutes: $lock->cleaningBufferMinutes,
                    source: $lock->source,
                    meta: $lock->meta,
                );
            }
        }
    }

    /**
     * @param mixed $value
     */
    private function normalizeDateTime(mixed $value): DateTimeImmutable
    {
        if ($value instanceof DateTimeImmutable) {
            return $value;
        }

        if (is_int($value)) {
            return (new DateTimeImmutable('@' . $value))
                ->setTimezone(new \DateTimeZone(date_default_timezone_get()));
        }

        if (is_string($value) && ctype_digit($value)) {
            return (new DateTimeImmutable('@' . $value))
                ->setTimezone(new \DateTimeZone(date_default_timezone_get()));
        }

        return new DateTimeImmutable((string) $value);
    }
}
