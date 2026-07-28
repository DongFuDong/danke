<?php

declare(strict_types=1);

namespace App\Modules\Booking\Infrastructure\Repositories;

use App\Modules\Booking\Domain\Contracts\BookingLockRepository;
use App\Modules\Booking\Domain\Entities\BookingLock;
use App\Modules\Booking\Domain\Enums\BookingLockStatus;
use DateTimeImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class DbBookingLockRepository implements BookingLockRepository
{
    public function queryActiveLocks(array $criteria = []): array
    {
        $query = $this->baseQuery()
            ->whereIn('status', BookingLockStatus::active());

        if (isset($criteria['room_id'])) {
            $query->where('room_id', (int) $criteria['room_id']);
        }

        if (isset($criteria['reservation_no'])) {
            $query->where('reservation_no', (string) $criteria['reservation_no']);
        }

        if (isset($criteria['source_no'])) {
            $query->where('source_no', (string) $criteria['source_no']);
        }

        if (isset($criteria['lock_no'])) {
            $query->where('lock_no', (string) $criteria['lock_no']);
        }

        if (isset($criteria['start_before'])) {
            $query->where('block_start_at', '<', $this->formatDateTime($criteria['start_before']));
        }

        if (isset($criteria['end_after'])) {
            $query->where('block_end_at', '>', $this->formatDateTime($criteria['end_after']));
        }

        return $query
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): BookingLock => $this->mapLock($row))
            ->all();
    }

    public function findByLockNo(string $lockNo): ?BookingLock
    {
        $row = $this->baseQuery()->where('lock_no', $lockNo)->first();

        return $row ? $this->mapLock($row) : null;
    }

    public function findByReservationNo(string $reservationNo): ?BookingLock
    {
        $row = $this->baseQuery()
            ->where('reservation_no', $reservationNo)
            ->orderByDesc('id')
            ->first();

        return $row ? $this->mapLock($row) : null;
    }

    public function findByIdempotencyKey(string $idempotencyKey): ?BookingLock
    {
        $row = $this->baseQuery()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        return $row ? $this->mapLock($row) : null;
    }

    public function queryOverlappingActiveLocks(
        int $roomId,
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        ?string $excludeLockNo = null,
    ): array {
        $query = $this->baseQuery()
            ->where('room_id', $roomId)
            ->whereIn('status', BookingLockStatus::active())
            ->where('block_start_at', '<', $endAt->format('Y-m-d H:i:s'))
            ->where('block_end_at', '>', $startAt->format('Y-m-d H:i:s'));

        if ($excludeLockNo !== null) {
            $query->where('lock_no', '!=', $excludeLockNo);
        }

        return $query
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): BookingLock => $this->mapLock($row))
            ->all();
    }

    public function save(BookingLock $bookingLock): BookingLock
    {
        $payload = [
            'lock_no' => $bookingLock->lockNo,
            'lock_key' => $bookingLock->lockKey,
            'reservation_no' => $bookingLock->reservationNo,
            'source_no' => $bookingLock->sourceNo,
            'promoted_order_no' => $bookingLock->promotedOrderNo,
            'store_id' => $bookingLock->storeId,
            'room_id' => $bookingLock->roomId,
            'status' => $bookingLock->status,
            'lock_type' => $bookingLock->lockType,
            'active_token' => $bookingLock->activeToken,
            'idempotency_key' => $bookingLock->idempotencyKey,
            'block_start_at' => $bookingLock->blockStartAt->format('Y-m-d H:i:s'),
            'block_end_at' => $bookingLock->blockEndAt->format('Y-m-d H:i:s'),
            'hold_expires_at' => $bookingLock->holdExpiresAt?->format('Y-m-d H:i:s'),
            'confirmed_at' => $bookingLock->confirmedAt?->format('Y-m-d H:i:s'),
            'released_at' => $bookingLock->releasedAt?->format('Y-m-d H:i:s'),
            'cleaning_buffer_minutes' => $bookingLock->cleaningBufferMinutes,
            'source' => $bookingLock->source,
            'meta' => $bookingLock->meta !== null ? json_encode($bookingLock->meta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'updated_at' => now(),
        ];

        if ($bookingLock->id === null) {
            $payload['created_at'] = now();
            DB::table('booking_locks')->insertGetId($payload);

            return $this->findByLockNo($bookingLock->lockNo) ?? $bookingLock;
        }

        DB::table('booking_locks')
            ->where('id', $bookingLock->id)
            ->update($payload);

        return $this->findByLockNo($bookingLock->lockNo) ?? $bookingLock;
    }

    public function expireDueLocks(DateTimeImmutable $now): array
    {
        $dueLocks = $this->baseQuery()
            ->where('status', BookingLockStatus::HELD)
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', $now->format('Y-m-d H:i:s'))
            ->get()
            ->map(fn (object $row): BookingLock => $this->mapLock($row))
            ->all();

        if ($dueLocks === []) {
            return [];
        }

        DB::table('booking_locks')
            ->whereIn('lock_no', array_map(static fn (BookingLock $lock): string => $lock->lockNo, $dueLocks))
            ->update([
                'status' => BookingLockStatus::EXPIRED,
                'released_at' => $now->format('Y-m-d H:i:s'),
                'updated_at' => now(),
            ]);

        return array_map(
            static fn (BookingLock $lock): BookingLock => new BookingLock(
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
            ),
            $dueLocks
        );
    }

    public function releaseByReservationNo(string $reservationNo): void
    {
        DB::table('booking_locks')
            ->where('reservation_no', $reservationNo)
            ->whereIn('status', BookingLockStatus::active())
            ->update([
                'status' => BookingLockStatus::RELEASED,
                'released_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function baseQuery(): Builder
    {
        return DB::table('booking_locks');
    }

    private function mapLock(object $row): BookingLock
    {
        return new BookingLock(
            id: (int) $row->id,
            lockNo: (string) $row->lock_no,
            lockKey: (string) $row->lock_key,
            reservationNo: $row->reservation_no !== null ? (string) $row->reservation_no : null,
            sourceNo: $row->source_no !== null ? (string) $row->source_no : null,
            promotedOrderNo: $row->promoted_order_no !== null ? (string) $row->promoted_order_no : null,
            storeId: $row->store_id !== null ? (int) $row->store_id : null,
            roomId: $row->room_id !== null ? (int) $row->room_id : null,
            status: (string) $row->status,
            lockType: (string) $row->lock_type,
            activeToken: $row->active_token !== null ? (string) $row->active_token : null,
            idempotencyKey: $row->idempotency_key !== null ? (string) $row->idempotency_key : null,
            blockStartAt: new DateTimeImmutable((string) $row->block_start_at),
            blockEndAt: new DateTimeImmutable((string) $row->block_end_at),
            holdExpiresAt: $row->hold_expires_at !== null ? new DateTimeImmutable((string) $row->hold_expires_at) : null,
            confirmedAt: $row->confirmed_at !== null ? new DateTimeImmutable((string) $row->confirmed_at) : null,
            releasedAt: $row->released_at !== null ? new DateTimeImmutable((string) $row->released_at) : null,
            cleaningBufferMinutes: (int) ($row->cleaning_buffer_minutes ?? 30),
            source: (string) ($row->source ?? 'booking'),
            meta: is_string($row->meta) ? json_decode($row->meta, true, 512, JSON_THROW_ON_ERROR) : null,
        );
    }

    /**
     * @param array<string, mixed>|DateTimeImmutable|string|int $value
     */
    private function formatDateTime(mixed $value): string
    {
        if ($value instanceof DateTimeImmutable) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_int($value)) {
            return (new DateTimeImmutable('@' . $value))->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s');
        }

        return (new DateTimeImmutable((string) $value))->format('Y-m-d H:i:s');
    }

}
