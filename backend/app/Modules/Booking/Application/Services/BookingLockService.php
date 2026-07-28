<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

use App\Modules\Booking\Domain\Contracts\BookingLockRepository;
use App\Modules\Booking\Domain\Entities\BookingLock;
use App\Modules\Booking\Domain\Enums\BookingLockStatus;
use App\Modules\Booking\Infrastructure\Repositories\DbBookingLockRepository;
use App\Modules\Booking\Infrastructure\Repositories\InMemoryBookingLockRepository;
use App\Shared\Infrastructure\Lock\ArrayLockStore;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use App\Shared\Support\Lock\LockKey;
use App\Shared\Support\Lock\LockService;
use App\Shared\Support\Lock\Exceptions\LockUnavailableException;
use DateInterval;
use DateTimeImmutable;
use Illuminate\Container\Container;
use Illuminate\Support\Str;

class BookingLockService
{
    private readonly BookingLockRepository $bookingLockRepository;

    private readonly LockService $lockService;

    public function __construct(
        ?BookingLockRepository $bookingLockRepository = null,
        ?LockService $lockService = null,
    ) {
        $this->bookingLockRepository = $bookingLockRepository ?? $this->resolveDefaultRepository();
        $this->lockService = $lockService ?? $this->resolveDefaultLockService();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function lock(array $payload): array
    {
        $roomId = (int) ($payload['room_id'] ?? 0);
        $storeId = isset($payload['store_id']) ? (int) $payload['store_id'] : null;
        $startAt = $this->normalizeDateTime($payload['start_at'] ?? 'now');
        $endAt = $this->normalizeDateTime($payload['end_at'] ?? 'now +30 minutes');
        $holdSeconds = max(60, (int) ($payload['hold_seconds'] ?? 900));
        $idempotencyKey = isset($payload['idempotency_key']) && $payload['idempotency_key'] !== ''
            ? (string) $payload['idempotency_key']
            : null;

        if ($roomId <= 0 || $endAt <= $startAt) {
            return [
                'service' => self::class,
                'action' => 'lock',
                'status' => 'rejected',
                'accepted' => false,
                'conflict_reason' => 'invalid_lock_range',
                'message' => 'BookingLockService rejected the lock because room or time range is invalid.',
            ];
        }

        if ($idempotencyKey !== null) {
            $existingByIdempotency = $this->bookingLockRepository->findByIdempotencyKey($idempotencyKey);

            if ($existingByIdempotency !== null) {
                return $this->buildReplayResponse($existingByIdempotency);
            }
        }

        $roomLockKey = LockKey::bookingRoom($roomId);

        try {
            return $this->lockService->withLock(
                $roomLockKey,
                5,
                function () use ($payload, $roomId, $storeId, $startAt, $endAt, $holdSeconds, $idempotencyKey): array {
                    $referenceNow = $this->normalizeDateTime($payload['now'] ?? $payload['hold_base_at'] ?? 'now');
                    $this->bookingLockRepository->expireDueLocks($referenceNow);

                    if ($idempotencyKey !== null) {
                        $existingByIdempotency = $this->bookingLockRepository->findByIdempotencyKey($idempotencyKey);
                        if ($existingByIdempotency !== null) {
                            return $this->buildReplayResponse($existingByIdempotency);
                        }
                    }

                    $overlappingLocks = $this->bookingLockRepository->queryOverlappingActiveLocks($roomId, $startAt, $endAt);
                    if ($overlappingLocks !== []) {
                        return [
                            'service' => self::class,
                            'action' => 'lock',
                            'status' => 'rejected',
                            'accepted' => false,
                            'room_id' => $roomId,
                            'conflict_reason' => 'existing_active_lock',
                            'blocking_lock_no' => $overlappingLocks[0]->lockNo,
                            'message' => 'BookingLockService rejected the lock because the room-time range is already locked.',
                        ];
                    }

                    $holdBaseTime = $this->normalizeDateTime($payload['hold_base_at'] ?? $payload['now'] ?? 'now');
                    $lock = new BookingLock(
                        id: null,
                        lockNo: 'BL-' . strtoupper(Str::random(12)),
                        lockKey: LockKey::bookingSlot($roomId, $startAt, $endAt),
                        reservationNo: isset($payload['reservation_no']) ? (string) $payload['reservation_no'] : null,
                        sourceNo: isset($payload['source_no']) ? (string) $payload['source_no'] : (isset($payload['reservation_no']) ? (string) $payload['reservation_no'] : null),
                        promotedOrderNo: null,
                        storeId: $storeId,
                        roomId: $roomId,
                        status: BookingLockStatus::HELD,
                        lockType: (string) ($payload['lock_type'] ?? 'hold'),
                        activeToken: (string) ($payload['active_token'] ?? Str::uuid()),
                        idempotencyKey: $idempotencyKey,
                        blockStartAt: $startAt,
                        blockEndAt: $endAt,
                        holdExpiresAt: $holdBaseTime->add(new DateInterval(sprintf('PT%dS', $holdSeconds))),
                        confirmedAt: null,
                        releasedAt: null,
                        cleaningBufferMinutes: max(0, (int) ($payload['cleaning_buffer_minutes'] ?? 30)),
                        source: (string) ($payload['source'] ?? 'booking'),
                        meta: is_array($payload['meta'] ?? null) ? $payload['meta'] : null,
                    );

                    $saved = $this->bookingLockRepository->save($lock);

                    return [
                        'service' => self::class,
                        'action' => 'lock',
                        'status' => BookingLockStatus::HELD,
                        'accepted' => true,
                        'lock_no' => $saved->lockNo,
                        'lock_key' => $saved->lockKey,
                        'lock_token' => $saved->activeToken,
                        'room_id' => $saved->roomId,
                        'reservation_no' => $saved->reservationNo,
                        'source_no' => $saved->sourceNo,
                        'hold_expires_at' => $saved->holdExpiresAt?->format(DATE_ATOM),
                        'expire_at' => $saved->holdExpiresAt?->format(DATE_ATOM),
                        'locked_slot' => [
                            'room_id' => $saved->roomId,
                            'start_at' => $saved->blockStartAt->format(DATE_ATOM),
                            'end_at' => $saved->blockEndAt->format(DATE_ATOM),
                        ],
                        'idempotency_key' => $saved->idempotencyKey,
                        'lock_table' => 'booking_locks',
                        'message' => 'BookingLockService created the only active hold for this room-time range.',
                    ];
                },
                $idempotencyKey ?? null,
            );
        } catch (LockUnavailableException) {
            return [
                'service' => self::class,
                'action' => 'lock',
                'status' => 'rejected',
                'accepted' => false,
                'room_id' => $roomId,
                'conflict_reason' => 'concurrent_lock_unavailable',
                'message' => 'BookingLockService rejected the lock because another request is already locking this room timeline.',
            ];
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function release(array $payload): array
    {
        $lock = $this->resolveTargetLock($payload);

        if ($lock === null) {
            return [
                'service' => self::class,
                'action' => 'release',
                'status' => 'not_found',
                'released' => false,
                'message' => 'BookingLockService could not find the target lock to release.',
            ];
        }

        if (in_array($lock->status, [BookingLockStatus::RELEASED, BookingLockStatus::EXPIRED], true)) {
            return [
                'service' => self::class,
                'action' => 'release',
                'status' => $lock->status,
                'released' => false,
                'lock_no' => $lock->lockNo,
                'message' => 'BookingLockService release is idempotent for already released or expired locks.',
            ];
        }

        if (! $this->canReleaseLock($lock, $payload)) {
            return [
                'service' => self::class,
                'action' => 'release',
                'status' => 'rejected',
                'released' => false,
                'lock_no' => $lock->lockNo,
                'conflict_reason' => 'lock_token_mismatch',
                'message' => 'BookingLockService rejected the release because the caller did not provide the matching lock token.',
            ];
        }

        try {
            return $this->lockService->withLock(
                LockKey::bookingRoom((int) $lock->roomId),
                5,
                function () use ($lock, $payload): array {
                    $releasedAt = $this->normalizeDateTime($payload['released_at'] ?? 'now');
                    $updated = new BookingLock(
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
                        releasedAt: $releasedAt,
                        cleaningBufferMinutes: $lock->cleaningBufferMinutes,
                        source: $lock->source,
                        meta: $lock->meta,
                    );

                    $saved = $this->bookingLockRepository->save($updated);

                    return [
                        'service' => self::class,
                        'action' => 'release',
                        'status' => BookingLockStatus::RELEASED,
                        'released' => true,
                        'lock_no' => $saved->lockNo,
                        'lock_token' => $saved->activeToken,
                        'released_at' => $saved->releasedAt?->format(DATE_ATOM),
                        'message' => 'BookingLockService released the lock and removed it from active occupancy.',
                    ];
                }
            );
        } catch (LockUnavailableException) {
            return [
                'service' => self::class,
                'action' => 'release',
                'status' => 'rejected',
                'released' => false,
                'lock_no' => $lock->lockNo,
                'conflict_reason' => 'concurrent_lock_unavailable',
                'message' => 'BookingLockService could not release the lock because another request is already changing this room timeline.',
            ];
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function expire(array $payload = []): array
    {
        $now = $this->normalizeDateTime($payload['now'] ?? 'now');
        $expiredLocks = $this->bookingLockRepository->expireDueLocks($now);

        return [
            'service' => self::class,
            'action' => 'expire',
            'status' => 'completed',
            'expired_count' => count($expiredLocks),
            'expired_lock_nos' => array_map(static fn (BookingLock $lock): string => $lock->lockNo, $expiredLocks),
            'message' => 'BookingLockService expired stale holds so they no longer block new requests.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function promote(array $payload): array
    {
        $lock = $this->resolveTargetLock($payload);

        if ($lock === null) {
            return [
                'service' => self::class,
                'action' => 'promote',
                'status' => 'not_found',
                'promoted' => false,
                'message' => 'BookingLockService could not find the target lock to promote.',
            ];
        }

        if ($lock->status === BookingLockStatus::PROMOTED) {
            return [
                'service' => self::class,
                'action' => 'promote',
                'status' => BookingLockStatus::PROMOTED,
                'promoted' => true,
                'lock_no' => $lock->lockNo,
                'lock_token' => $lock->activeToken,
                'order_no' => $lock->promotedOrderNo,
                'message' => 'BookingLockService promote is idempotent for already promoted locks.',
            ];
        }

        if ($lock->status !== BookingLockStatus::HELD || ($lock->holdExpiresAt !== null && $lock->holdExpiresAt <= $this->normalizeDateTime($payload['promoted_at'] ?? 'now'))) {
            return [
                'service' => self::class,
                'action' => 'promote',
                'status' => 'rejected',
                'promoted' => false,
                'lock_no' => $lock->lockNo,
                'conflict_reason' => 'lock_not_promotable',
                'message' => 'BookingLockService rejected the promote request because the lock is no longer an active hold.',
            ];
        }

        try {
            return $this->lockService->withLock(
                LockKey::bookingRoom((int) $lock->roomId),
                5,
                function () use ($lock, $payload): array {
                    $promotedAt = $this->normalizeDateTime($payload['promoted_at'] ?? 'now');
                    $updated = new BookingLock(
                        id: $lock->id,
                        lockNo: $lock->lockNo,
                        lockKey: $lock->lockKey,
                        reservationNo: $lock->reservationNo,
                        sourceNo: $lock->sourceNo,
                        promotedOrderNo: isset($payload['order_no']) ? (string) $payload['order_no'] : $lock->promotedOrderNo,
                        storeId: $lock->storeId,
                        roomId: $lock->roomId,
                        status: BookingLockStatus::PROMOTED,
                        lockType: (string) ($payload['lock_type'] ?? 'confirmed'),
                        activeToken: $lock->activeToken,
                        idempotencyKey: $lock->idempotencyKey,
                        blockStartAt: $lock->blockStartAt,
                        blockEndAt: $lock->blockEndAt,
                        holdExpiresAt: null,
                        confirmedAt: $promotedAt,
                        releasedAt: null,
                        cleaningBufferMinutes: $lock->cleaningBufferMinutes,
                        source: (string) ($payload['source'] ?? $lock->source),
                        meta: $lock->meta,
                    );

                    $saved = $this->bookingLockRepository->save($updated);

                    return [
                        'service' => self::class,
                        'action' => 'promote',
                        'status' => BookingLockStatus::PROMOTED,
                        'promoted' => true,
                        'lock_no' => $saved->lockNo,
                        'lock_token' => $saved->activeToken,
                        'order_no' => $saved->promotedOrderNo,
                        'confirmed_at' => $saved->confirmedAt?->format(DATE_ATOM),
                        'message' => 'BookingLockService promoted the hold into formal occupancy after payment success.',
                    ];
                }
            );
        } catch (LockUnavailableException) {
            return [
                'service' => self::class,
                'action' => 'promote',
                'status' => 'rejected',
                'promoted' => false,
                'lock_no' => $lock->lockNo,
                'conflict_reason' => 'concurrent_lock_unavailable',
                'message' => 'BookingLockService could not promote the lock because another request is already changing this room timeline.',
            ];
        }
    }

    /**
     * @return list<BookingLock>
     */
    public function queryBlockingLocks(int $roomId, DateTimeImmutable $startAt, DateTimeImmutable $endAt): array
    {
        return $this->bookingLockRepository->queryOverlappingActiveLocks($roomId, $startAt, $endAt);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveTargetLock(array $payload): ?BookingLock
    {
        if (! empty($payload['lock_no'])) {
            return $this->bookingLockRepository->findByLockNo((string) $payload['lock_no']);
        }

        if (! empty($payload['reservation_no'])) {
            return $this->bookingLockRepository->findByReservationNo((string) $payload['reservation_no']);
        }

        if (! empty($payload['idempotency_key'])) {
            return $this->bookingLockRepository->findByIdempotencyKey((string) $payload['idempotency_key']);
        }

        return null;
    }

    private function buildReplayResponse(BookingLock $existing): array
    {
        return [
            'service' => self::class,
            'action' => 'lock',
            'status' => 'replayed',
            'accepted' => in_array($existing->status, BookingLockStatus::active(), true),
            'lock_no' => $existing->lockNo,
            'lock_key' => $existing->lockKey,
            'lock_token' => $existing->activeToken,
            'room_id' => $existing->roomId,
            'reservation_no' => $existing->reservationNo,
            'source_no' => $existing->sourceNo,
            'hold_expires_at' => $existing->holdExpiresAt?->format(DATE_ATOM),
            'expire_at' => $existing->holdExpiresAt?->format(DATE_ATOM),
            'locked_slot' => [
                'room_id' => $existing->roomId,
                'start_at' => $existing->blockStartAt->format(DATE_ATOM),
                'end_at' => $existing->blockEndAt->format(DATE_ATOM),
            ],
            'idempotency_key' => $existing->idempotencyKey,
            'message' => 'BookingLockService replayed the existing result for the same idempotency key.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function canReleaseLock(BookingLock $lock, array $payload): bool
    {
        if (($payload['force_release'] ?? false) === true) {
            return true;
        }

        $releaseReason = (string) ($payload['release_reason'] ?? '');
        if (in_array($releaseReason, ['order_cancel', 'system_expire', 'admin_override'], true)) {
            return true;
        }

        $providedToken = $payload['lock_token'] ?? $payload['active_token'] ?? null;
        if (! is_string($providedToken) || $providedToken === '') {
            return false;
        }

        return $lock->activeToken === $providedToken;
    }

    private function resolveDefaultRepository(): BookingLockRepository
    {
        if ($this->containerHas('db')) {
            return new DbBookingLockRepository();
        }

        return new InMemoryBookingLockRepository();
    }

    private function resolveDefaultLockService(): LockService
    {
        if ($this->containerHas(LockStoreInterface::class)) {
            /** @var LockStoreInterface $lockStore */
            $lockStore = app(LockStoreInterface::class);

            return new LockService($lockStore);
        }

        return new LockService(new ArrayLockStore());
    }

    private function containerHas(string $abstract): bool
    {
        $container = Container::getInstance();

        return $container instanceof Container && $container->bound($abstract);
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
