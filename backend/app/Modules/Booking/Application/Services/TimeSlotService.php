<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

use App\Modules\Booking\Domain\Contracts\BusinessHourChecker;
use App\Modules\Booking\Domain\Contracts\PricePreviewClient;
use App\Modules\Booking\Domain\Policies\CleaningBufferPolicy;
use App\Shared\Support\Lock\LockService;
use DateInterval;
use DateTimeImmutable;

class TimeSlotService
{
    private ?BookingLockService $bookingLockService;

    public function __construct(
        private readonly ?LockService $lockService = null,
        private readonly ?BusinessHourChecker $businessHourChecker = null,
        private readonly ?PricePreviewClient $pricePreviewClient = null,
        private readonly ?CleaningBufferPolicy $cleaningBufferPolicy = null,
        private readonly ?BookingRuleService $bookingRuleService = null,
        ?BookingLockService $bookingLockService = null,
    ) {
        $this->bookingLockService = $bookingLockService;
    }

    /**
     * @param array<string, mixed> $criteria
     * @return array<string, mixed>
     */
    public function queryAvailableSlots(array $criteria): array
    {
        $rules = $this->bookingRuleService()->readRules($criteria);
        $intervalMinutes = (int) $rules['slot_interval_minutes'];
        $slotDurationMinutes = (int) $rules['slot_duration_minutes'];
        $slotCount = (int) $rules['slot_count'];
        $storeId = (int) $rules['store_id'];
        $roomId = (int) $rules['room_id'];
        $referenceNow = $criteria['now'] ?? $criteria['hold_base_at'] ?? $criteria['start_at'] ?? 'now';
        $this->bookingLockService()->expire([
            'now' => $referenceNow,
        ]);
        $availableSlots = [];

        for ($index = 0; $index < $slotCount; $index++) {
            $slotStart = $rules['query_start_at']->add(new DateInterval(sprintf('PT%dM', $index * $intervalMinutes)));
            $slotEnd = $slotStart->add(new DateInterval(sprintf('PT%dM', $slotDurationMinutes)));
            $evaluation = $this->evaluateSlot($storeId, $roomId, $slotStart, $slotEnd, $rules, $criteria);
            $blockingLocks = $this->bookingLockService()->queryBlockingLocks($roomId, $slotStart, $slotEnd);
            $isLockedByBookingLock = $blockingLocks !== [];

            $availableSlots[] = [
                'slot_no' => $index + 1,
                'start_at' => $slotStart->format(DATE_ATOM),
                'end_at' => $slotEnd->format(DATE_ATOM),
                'is_available' => $evaluation['is_available'] && ! $isLockedByBookingLock,
                'availability_status' => $isLockedByBookingLock ? 'unavailable' : $evaluation['availability_status'],
                'status' => $isLockedByBookingLock ? 'reserved' : $evaluation['legacy_status'],
                'unavailable_reason' => $isLockedByBookingLock ? 'tracked_hold_conflict' : $evaluation['unavailable_reason'],
                'unavailable_reason_text' => $isLockedByBookingLock
                    ? 'The slot is currently held by another in-flight reservation.'
                    : $evaluation['unavailable_reason_text'],
                'reasons' => $isLockedByBookingLock
                    ? array_values(array_unique(array_merge($evaluation['reasons'], ['tracked_hold_conflict'])))
                    : $evaluation['reasons'],
                'blocking_lock_nos' => array_map(
                    static fn ($lock): string => $lock->lockNo,
                    $blockingLocks
                ),
                'price_placeholder' => [
                    'status' => 'placeholder',
                    'amount' => null,
                    'currency' => 'CNY',
                    'pricing_rule_id' => null,
                ],
            ];
        }

        $pricePreview = $this->pricePreviewClient?->previewSlots($storeId, $roomId, $availableSlots, $criteria) ?? [
            'delegates_to' => 'PricingCenter',
            'status' => 'placeholder',
        ];

        return [
            'service' => self::class,
            'action' => 'query_available_slots',
            'status' => 'ready',
            'criteria' => $criteria,
            'room_id' => $roomId,
            'store_id' => $storeId,
            'query_date' => $rules['query_date'],
            'slot_truth' => 'booking_locks',
            'interval_minutes' => $intervalMinutes,
            'slot_duration_minutes' => $slotDurationMinutes,
            'available_slots' => $availableSlots,
            'slots' => $availableSlots,
            'business_hour_source' => $this->businessHourChecker === null ? 'placeholder_only' : 'BusinessHourChecker',
            'cleaning_buffer_policy' => $rules['cleaning_buffer_minutes'],
            'rule_snapshot' => [
                'business_hours' => array_map(
                    static fn (array $window): array => [
                        'label' => $window['label'],
                        'start_at' => $window['start_at']->format(DATE_ATOM),
                        'end_at' => $window['end_at']->format(DATE_ATOM),
                    ],
                    $rules['business_hours']
                ),
                'room_enabled_flag' => $rules['room_enabled_flag'],
                'room_state' => $rules['room_state'],
                'cleaning_buffer_minutes' => $rules['cleaning_buffer_minutes'],
                'rule_sources' => $rules['rule_sources'],
            ],
            'price_preview' => $pricePreview,
            'pricing_responsibility' => 'PricingCenter',
            'message' => 'TimeSlotService returns backend-calculated available_slots so the frontend no longer has to infer business hours, cross-day windows, cleaning buffer, or disabled-room rules.',
        ];
    }

    /**
     * @param array<string, mixed> $criteria
     * @return array<string, mixed>
     */
    public function assertSlotAvailable(array $criteria): array
    {
        $criteria['hold_base_at'] ??= $criteria['start_at'] ?? null;

        $rules = $this->bookingRuleService()->readRules($criteria);
        $roomId = (int) $rules['room_id'];
        $storeId = (int) $rules['store_id'];
        $startAt = $this->normalizeDateTime($criteria['start_at'] ?? $rules['query_start_at']);
        $endAt = $this->normalizeDateTime($criteria['end_at'] ?? $startAt->add(
            new DateInterval(sprintf('PT%dM', (int) $rules['slot_duration_minutes']))
        ));
        $evaluation = $this->evaluateSlot($storeId, $roomId, $startAt, $endAt, $rules, $criteria);
        $this->bookingLockService()->expire([
            'now' => $criteria['now'] ?? $criteria['hold_base_at'] ?? $criteria['start_at'] ?? 'now',
        ]);
        $blockingLocks = $this->bookingLockService()->queryBlockingLocks($roomId, $startAt, $endAt);
        $trackedConflict = $blockingLocks !== [];
        $occupiedConflict = in_array('existing_booking_conflict', $evaluation['reasons'], true);
        $cleaningConflict = in_array('cleaning_buffer', $evaluation['reasons'], true);
        $roomDisabledConflict = $evaluation['unavailable_reason'] === 'room_disabled';
        $businessHourConflict = $evaluation['unavailable_reason'] === 'outside_business_hours';

        return [
            'service' => self::class,
            'action' => 'assert_slot_available',
            'status' => 'ready',
            'criteria' => $criteria,
            'available' => $evaluation['is_available'] && ! $trackedConflict,
            'unavailable_reason' => $trackedConflict ? 'tracked_hold_conflict' : $evaluation['unavailable_reason'],
            'unavailable_reason_text' => $trackedConflict ? 'The slot is already held by another in-flight reservation.' : $evaluation['unavailable_reason_text'],
            'blocking_lock_nos' => array_map(
                static fn ($lock): string => $lock->lockNo,
                $blockingLocks
            ),
            'conflict_rules' => [
                'existing_booking_conflict' => $occupiedConflict,
                'tracked_hold_conflict' => $trackedConflict,
                'booking_lock_conflict' => $trackedConflict,
                'cleaning_buffer_conflict' => $cleaningConflict,
                'room_disabled_conflict' => $roomDisabledConflict,
                'outside_business_hours_conflict' => $businessHourConflict,
            ],
            'message' => 'TimeSlotService slot availability is judged centrally by backend rules and room occupancy truth.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function holdSlots(array $payload): array
    {
        $roomId = (int) ($payload['room_id'] ?? 0);
        $payload['hold_base_at'] ??= $payload['start_at'] ?? null;
        $assertion = $this->assertSlotAvailable($payload);

        if (! ($assertion['available'] ?? false)) {
            return [
                'service' => self::class,
                'action' => 'hold_slots',
                'status' => 'rejected',
                'accepted' => false,
                'room_id' => $roomId,
                'conflict_reason' => $assertion['unavailable_reason'] ?? 'slot_not_available',
                'blocking_lock_no' => $assertion['blocking_lock_nos'][0] ?? null,
                'availability' => $assertion,
                'message' => 'TimeSlotService rejected the hold because the room-time range is already occupied or buffered.',
            ];
        }
        $lockResult = $this->bookingLockService()->lock($payload);

        return [
            'service' => self::class,
            'action' => 'hold_slots',
            'status' => $lockResult['status'],
            'accepted' => (bool) ($lockResult['accepted'] ?? false),
            'payload' => $payload,
            'lock_table' => 'booking_locks',
            'lock_mode' => 'room_timeline_mutex_plus_booking_locks',
            'lock_no' => $lockResult['lock_no'] ?? null,
            'lock_key' => $lockResult['lock_key'] ?? null,
            'hold_expires_at' => $lockResult['hold_expires_at'] ?? null,
            'conflict_reason' => ($lockResult['conflict_reason'] ?? null) === 'existing_active_lock'
                ? 'tracked_hold_conflict'
                : ($lockResult['conflict_reason'] ?? null),
            'lock_result' => $lockResult,
            'message' => ($lockResult['accepted'] ?? false)
                ? 'TimeSlotService accepted the slot hold through BookingLockService as the only lock entrypoint.'
                : 'TimeSlotService rejected the hold through BookingLockService because the room-time range is already occupied or being locked.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function confirmSlots(array $payload): array
    {
        $promoteResult = $this->bookingLockService()->promote($payload);

        return [
            'service' => self::class,
            'action' => 'confirm_slots',
            'status' => ($promoteResult['promoted'] ?? false) ? 'confirmed' : $promoteResult['status'],
            'payload' => $payload,
            'promoted' => (bool) ($promoteResult['promoted'] ?? false),
            'lock_no' => $promoteResult['lock_no'] ?? null,
            'order_no' => $promoteResult['order_no'] ?? null,
            'lock_result' => $promoteResult,
            'message' => 'TimeSlotService confirm delegates hold promotion to BookingLockService so payment success becomes formal occupancy in one place.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function releaseSlots(array $payload): array
    {
        $releaseResult = $this->bookingLockService()->release($payload);

        return [
            'service' => self::class,
            'action' => 'release_slots',
            'status' => $releaseResult['status'],
            'payload' => $payload,
            'released' => (bool) ($releaseResult['released'] ?? false),
            'lock_no' => $releaseResult['lock_no'] ?? null,
            'lock_result' => $releaseResult,
            'message' => 'TimeSlotService release delegates to BookingLockService so stale or cancelled holds leave the centralized booking lock set.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function expireLocks(array $payload = []): array
    {
        $expireResult = $this->bookingLockService()->expire($payload);

        return [
            'service' => self::class,
            'action' => 'expire_locks',
            'status' => $expireResult['status'],
            'expired_lock_nos' => $expireResult['expired_lock_nos'] ?? [],
            'expired_count' => $expireResult['expired_count'] ?? 0,
            'lock_result' => $expireResult,
            'message' => 'TimeSlotService expire delegates stale-hold cleanup to BookingLockService so centralized lock truth stays reusable.',
        ];
    }

    private function cleaningBufferPolicy(): CleaningBufferPolicy
    {
        return $this->cleaningBufferPolicy ?? new CleaningBufferPolicy();
    }

    private function bookingRuleService(): BookingRuleService
    {
        return $this->bookingRuleService ?? new BookingRuleService();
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

    /**
     * @param mixed $ranges
     * @return list<array<string, mixed>>
     */
    private function normalizeRanges(mixed $ranges): array
    {
        if (! is_array($ranges)) {
            return [];
        }

        return array_values(array_filter(
            array_map(function (mixed $range): ?array {
                if (! is_array($range)) {
                    return null;
                }

                $roomId = isset($range['room_id']) ? (int) $range['room_id'] : 0;

                return [
                    'room_id' => $roomId,
                    'start_at' => $this->normalizeDateTime($range['start_at'] ?? 'now'),
                    'end_at' => $this->normalizeDateTime($range['end_at'] ?? 'now +30 minutes'),
                ];
            }, $ranges),
            static fn (?array $range): bool => $range !== null
        ));
    }

    /**
     * @param list<array<string, mixed>> $occupiedRanges
     */
    private function overlapsOccupiedRange(
        int $roomId,
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        array $occupiedRanges,
    ): bool {
        foreach ($occupiedRanges as $range) {
            $rangeRoomId = (int) ($range['room_id'] ?? 0);
            if ($rangeRoomId !== 0 && $roomId !== 0 && $rangeRoomId !== $roomId) {
                continue;
            }

            if ($this->rangesOverlap($startAt, $endAt, $range['start_at'], $range['end_at'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array<string, mixed>> $occupiedRanges
     * @param array<string, mixed> $storeConfig
     */
    private function hitsCleaningBuffer(
        DateTimeImmutable $slotStart,
        DateTimeImmutable $slotEnd,
        array $occupiedRanges,
        int $bufferMinutes,
    ): bool {
        foreach ($occupiedRanges as $range) {
            $bufferStart = $range['end_at'];
            $bufferEnd = $range['end_at']->add(new DateInterval(sprintf('PT%dM', $bufferMinutes)));

            if ($this->rangesOverlap($slotStart, $slotEnd, $bufferStart, $bufferEnd)) {
                return true;
            }
        }

        return false;
    }

    private function rangesOverlap(
        DateTimeImmutable $leftStart,
        DateTimeImmutable $leftEnd,
        DateTimeImmutable $rightStart,
        DateTimeImmutable $rightEnd,
    ): bool {
        return $leftStart < $rightEnd && $leftEnd > $rightStart;
    }

    /**
     * @param array<string, mixed> $rules
     * @param array<string, mixed> $criteria
     * @return array<string, mixed>
     */
    private function evaluateSlot(
        int $storeId,
        int $roomId,
        DateTimeImmutable $slotStart,
        DateTimeImmutable $slotEnd,
        array $rules,
        array $criteria,
    ): array {
        $roomUnavailable = $this->resolveRoomUnavailableReason($rules);

        if ($roomUnavailable !== null) {
            return $this->buildUnavailableEvaluation($roomUnavailable);
        }

        if (! $this->isWithinBusinessHours($storeId, $slotStart, $slotEnd, $rules['business_hours'], $criteria)) {
            return $this->buildUnavailableEvaluation('outside_business_hours');
        }

        if ($this->overlapsOccupiedRange($roomId, $slotStart, $slotEnd, $rules['occupied_ranges'])) {
            return $this->buildUnavailableEvaluation('occupied');
        }

        if ($this->hitsCleaningBuffer($slotStart, $slotEnd, $rules['occupied_ranges'], (int) $rules['cleaning_buffer_minutes'])) {
            return $this->buildUnavailableEvaluation('cleaning_buffer');
        }

        return [
            'is_available' => true,
            'availability_status' => 'available',
            'legacy_status' => 'available',
            'unavailable_reason' => null,
            'unavailable_reason_text' => null,
            'reasons' => [],
        ];
    }

    /**
     * @param list<array<string, mixed>> $businessHours
     * @param array<string, mixed> $criteria
     */
    private function isWithinBusinessHours(
        int $storeId,
        DateTimeImmutable $slotStart,
        DateTimeImmutable $slotEnd,
        array $businessHours,
        array $criteria,
    ): bool {
        if ($businessHours !== []) {
            foreach ($businessHours as $window) {
                if ($slotStart >= $window['start_at'] && $slotEnd <= $window['end_at']) {
                    return $storeId <= 0
                        || $this->businessHourChecker === null
                        || $this->businessHourChecker->isBookable($storeId, $slotStart, $slotEnd, $criteria);
                }
            }

            return false;
        }

        return $storeId <= 0
            || $this->businessHourChecker === null
            || $this->businessHourChecker->isBookable($storeId, $slotStart, $slotEnd, $criteria);
    }

    /**
     * @param array<string, mixed> $rules
     */
    private function resolveRoomUnavailableReason(array $rules): ?string
    {
        if (! (bool) $rules['room_enabled_flag']) {
            return 'room_disabled';
        }

        return match ((string) $rules['room_state']) {
            'DISABLED' => 'room_disabled',
            'MAINTENANCE' => 'room_maintenance',
            'LOCKED' => 'room_locked',
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function buildUnavailableEvaluation(string $reason): array
    {
        $reasonTextMap = [
            'room_disabled' => 'The room is disabled and cannot accept reservations.',
            'room_maintenance' => 'The room is under maintenance and cannot accept reservations.',
            'room_locked' => 'The room is locked and cannot accept reservations.',
            'outside_business_hours' => 'The slot crosses a non-bookable business-hour boundary.',
            'occupied' => 'The slot overlaps an existing reservation or confirmed block.',
            'cleaning_buffer' => 'The slot falls into the cleaning buffer after an occupied range.',
        ];

        $legacyStatusMap = [
            'room_disabled' => 'disabled',
            'room_maintenance' => 'maintenance',
            'room_locked' => 'locked',
            'outside_business_hours' => 'out_of_business_hours',
            'occupied' => 'sold',
            'cleaning_buffer' => 'reserved',
        ];

        $reasonCodeMap = [
            'room_disabled' => 'room_disabled',
            'room_maintenance' => 'room_state_maintenance',
            'room_locked' => 'room_state_locked',
            'outside_business_hours' => 'outside_business_hours',
            'occupied' => 'existing_booking_conflict',
            'cleaning_buffer' => 'cleaning_buffer',
        ];

        return [
            'is_available' => false,
            'availability_status' => 'unavailable',
            'legacy_status' => $legacyStatusMap[$reason] ?? 'unavailable',
            'unavailable_reason' => $reason,
            'unavailable_reason_text' => $reasonTextMap[$reason] ?? 'The slot is unavailable.',
            'reasons' => [$reasonCodeMap[$reason] ?? $reason],
        ];
    }

    private function bookingLockService(): BookingLockService
    {
        if ($this->bookingLockService === null) {
            $this->bookingLockService = new BookingLockService(
                lockService: $this->lockService,
            );
        }

        return $this->bookingLockService;
    }
}
