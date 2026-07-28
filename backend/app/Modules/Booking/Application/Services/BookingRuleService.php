<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

class BookingRuleService
{
    /**
     * @param array<string, mixed> $criteria
     * @return array<string, mixed>
     */
    public function readRules(array $criteria): array
    {
        $bookingRules = $this->normalizeRulePayload($criteria['booking_rules'] ?? []);
        $storeConfig = is_array($criteria['store_config'] ?? null) ? $criteria['store_config'] : [];
        $roomProfile = is_array($criteria['room_profile'] ?? null) ? $criteria['room_profile'] : [];

        $queryDate = $this->resolveQueryDate($criteria);
        $businessHours = $this->normalizeBusinessHours($criteria, $bookingRules, $storeConfig, $queryDate);
        $queryStartAt = $this->resolveQueryStartAt($criteria, $businessHours, $queryDate);
        $queryEndAt = $this->resolveQueryEndAt($criteria, $businessHours, $queryStartAt);
        $intervalMinutes = $this->resolvePositiveInt(
            $criteria['interval_minutes'] ?? $bookingRules['slot_interval_minutes'] ?? null,
            30
        );
        $slotDurationMinutes = $this->resolvePositiveInt(
            $criteria['slot_duration_minutes'] ?? $criteria['duration_minutes'] ?? $bookingRules['slot_duration_minutes'] ?? null,
            $intervalMinutes
        );
        $cleaningBufferMinutes = $this->resolvePositiveInt(
            $criteria['cleaning_buffer_minutes']
                ?? $bookingRules['cleaning_buffer_minutes']
                ?? $storeConfig['default_cleaning_buffer_minutes']
                ?? null,
            30
        );

        $explicitSlotCount = isset($criteria['slot_count']) ? (int) $criteria['slot_count'] : null;
        $slotCount = $explicitSlotCount !== null && $explicitSlotCount > 0
            ? $explicitSlotCount
            : max(
                1,
                (int) floor(($queryEndAt->getTimestamp() - $queryStartAt->getTimestamp()) / ($intervalMinutes * 60)) + 1
            );

        return [
            'store_id' => (int) ($criteria['store_id'] ?? $roomProfile['store_id'] ?? 0),
            'room_id' => (int) ($criteria['room_id'] ?? $roomProfile['room_id'] ?? $roomProfile['id'] ?? 0),
            'query_date' => $queryDate->format('Y-m-d'),
            'query_start_at' => $queryStartAt,
            'query_end_at' => $queryEndAt,
            'slot_interval_minutes' => $intervalMinutes,
            'slot_duration_minutes' => $slotDurationMinutes,
            'slot_count' => $slotCount,
            'business_hours' => $businessHours,
            'cleaning_buffer_minutes' => $cleaningBufferMinutes,
            'room_enabled_flag' => $this->resolveEnabledFlag($criteria, $roomProfile),
            'room_state' => strtoupper((string) ($criteria['room_state'] ?? $roomProfile['current_state'] ?? 'IDLE')),
            'occupied_ranges' => $this->normalizeRanges(
                $criteria['occupied_ranges'] ?? $criteria['booking_slots'] ?? []
            ),
            'rule_sources' => [
                'business_hours' => $businessHours !== [] ? 'booking_rules_or_store_config' : 'query_fallback',
                'cleaning_buffer' => array_key_exists('cleaning_buffer_minutes', $criteria)
                    ? 'criteria'
                    : (array_key_exists('cleaning_buffer_minutes', $bookingRules) ? 'booking_rules' : 'store_config_or_default'),
                'room_profile' => $roomProfile !== [] ? 'room_profile' : 'criteria_defaults',
                'occupied_ranges' => array_key_exists('booking_slots', $criteria) ? 'booking_slots' : 'occupied_ranges',
            ],
        ];
    }

    /**
     * @param mixed $rules
     * @return array<string, mixed>
     */
    private function normalizeRulePayload(mixed $rules): array
    {
        if (! is_array($rules)) {
            return [];
        }

        if (array_is_list($rules)) {
            $normalized = [];

            foreach ($rules as $rule) {
                if (! is_array($rule)) {
                    continue;
                }

                $key = $rule['rule_key'] ?? $rule['key'] ?? null;
                if (! is_string($key) || $key === '') {
                    continue;
                }

                $value = $rule['rule_value'] ?? $rule['value'] ?? null;
                if (is_string($value)) {
                    $decoded = json_decode($value, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $value = $decoded;
                    }
                }

                $normalized[$key] = $value;
            }

            return $normalized;
        }

        return $rules;
    }

    /**
     * @param array<string, mixed> $criteria
     * @param array<string, mixed> $bookingRules
     * @param array<string, mixed> $storeConfig
     * @return list<array<string, mixed>>
     */
    private function normalizeBusinessHours(
        array $criteria,
        array $bookingRules,
        array $storeConfig,
        DateTimeImmutable $queryDate,
    ): array {
        $rawWindows = $criteria['business_hours'] ?? $bookingRules['business_hours'] ?? $storeConfig['business_hours'] ?? null;

        if (is_array($rawWindows) && $rawWindows !== []) {
            return $this->normalizeBusinessHourWindows($rawWindows, $queryDate);
        }

        $legacyWindows = [];

        if (($storeConfig['tq_business_time_flag'] ?? $bookingRules['tq_business_time_flag'] ?? null)
            && ! empty($storeConfig['tq_business_start'] ?? $bookingRules['tq_business_start'] ?? null)
            && ! empty($storeConfig['tq_business_end'] ?? $bookingRules['tq_business_end'] ?? null)
        ) {
            $legacyWindows[] = [
                'label' => 'tq_business_hours',
                'start' => (string) ($storeConfig['tq_business_start'] ?? $bookingRules['tq_business_start']),
                'end' => (string) ($storeConfig['tq_business_end'] ?? $bookingRules['tq_business_end']),
            ];
        }

        if (($storeConfig['qp_business_time_flag'] ?? $bookingRules['qp_business_time_flag'] ?? null)
            && ! empty($storeConfig['qp_business_start'] ?? $bookingRules['qp_business_start'] ?? null)
            && ! empty($storeConfig['qp_business_end'] ?? $bookingRules['qp_business_end'] ?? null)
        ) {
            $legacyWindows[] = [
                'label' => 'qp_business_hours',
                'start' => (string) ($storeConfig['qp_business_start'] ?? $bookingRules['qp_business_start']),
                'end' => (string) ($storeConfig['qp_business_end'] ?? $bookingRules['qp_business_end']),
            ];
        }

        if ($legacyWindows !== []) {
            return $this->normalizeBusinessHourWindows($legacyWindows, $queryDate);
        }

        return [];
    }

    /**
     * @param list<mixed> $windows
     * @return list<array<string, mixed>>
     */
    private function normalizeBusinessHourWindows(array $windows, DateTimeImmutable $queryDate): array
    {
        $normalized = [];

        foreach ($windows as $index => $window) {
            if (! is_array($window)) {
                continue;
            }

            $startText = $window['start'] ?? $window['start_time'] ?? $window['business_start'] ?? null;
            $endText = $window['end'] ?? $window['end_time'] ?? $window['business_end'] ?? null;

            if (! is_string($startText) || ! is_string($endText) || $startText === '' || $endText === '') {
                continue;
            }

            $windowStart = new DateTimeImmutable($queryDate->format('Y-m-d') . ' ' . $this->normalizeTimeText($startText));
            $windowEnd = new DateTimeImmutable($queryDate->format('Y-m-d') . ' ' . $this->normalizeTimeText($endText));

            if ($windowEnd <= $windowStart) {
                $windowEnd = $windowEnd->add(new DateInterval('P1D'));
            }

            $normalized[] = [
                'label' => (string) ($window['label'] ?? ('window_' . ($index + 1))),
                'start_at' => $windowStart,
                'end_at' => $windowEnd,
            ];
        }

        usort($normalized, static fn (array $left, array $right): int => $left['start_at'] <=> $right['start_at']);

        return $normalized;
    }

    /**
     * @param array<string, mixed> $criteria
     * @param list<array<string, mixed>> $businessHours
     */
    private function resolveQueryStartAt(array $criteria, array $businessHours, DateTimeImmutable $queryDate): DateTimeImmutable
    {
        if (isset($criteria['start_at'])) {
            return $this->normalizeDateTime($criteria['start_at']);
        }

        if ($businessHours !== []) {
            return $businessHours[0]['start_at'];
        }

        return new DateTimeImmutable($queryDate->format('Y-m-d 00:00:00'));
    }

    /**
     * @param array<string, mixed> $criteria
     * @param list<array<string, mixed>> $businessHours
     */
    private function resolveQueryEndAt(
        array $criteria,
        array $businessHours,
        DateTimeImmutable $queryStartAt,
    ): DateTimeImmutable {
        if (isset($criteria['end_at'])) {
            return $this->normalizeDateTime($criteria['end_at']);
        }

        if ($businessHours !== []) {
            $lastWindow = $businessHours[array_key_last($businessHours)];

            return $lastWindow['end_at'];
        }

        return $queryStartAt->add(new DateInterval('P1D'));
    }

    /**
     * @param array<string, mixed> $criteria
     */
    private function resolveQueryDate(array $criteria): DateTimeImmutable
    {
        if (! empty($criteria['date'])) {
            return new DateTimeImmutable((string) $criteria['date'] . ' 00:00:00');
        }

        if (! empty($criteria['start_at'])) {
            return $this->normalizeDateTime($criteria['start_at'])->setTime(0, 0, 0);
        }

        return new DateTimeImmutable('today', new DateTimeZone(date_default_timezone_get()));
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

        $normalized = [];

        foreach ($ranges as $range) {
            if (! is_array($range)) {
                continue;
            }

            $startAt = $range['start_at'] ?? $range['block_start_at'] ?? null;
            $endAt = $range['end_at'] ?? $range['block_end_at'] ?? null;

            if ($startAt === null || $endAt === null) {
                continue;
            }

            $normalized[] = [
                'room_id' => isset($range['room_id']) ? (int) $range['room_id'] : 0,
                'start_at' => $this->normalizeDateTime($startAt),
                'end_at' => $this->normalizeDateTime($endAt),
                'status' => (string) ($range['status'] ?? 'occupied'),
                'source' => (string) ($range['source'] ?? 'booking'),
            ];
        }

        usort($normalized, static fn (array $left, array $right): int => $left['start_at'] <=> $right['start_at']);

        return $normalized;
    }

    /**
     * @param array<string, mixed> $criteria
     * @param array<string, mixed> $roomProfile
     */
    private function resolveEnabledFlag(array $criteria, array $roomProfile): bool
    {
        if (array_key_exists('enabled_flag', $criteria)) {
            return (bool) $criteria['enabled_flag'];
        }

        if (array_key_exists('enabled_flag', $roomProfile)) {
            return (bool) $roomProfile['enabled_flag'];
        }

        return true;
    }

    private function resolvePositiveInt(mixed $value, int $default): int
    {
        $resolved = (int) $value;

        return $resolved > 0 ? $resolved : $default;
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
                ->setTimezone(new DateTimeZone(date_default_timezone_get()));
        }

        if (is_string($value) && ctype_digit($value)) {
            return (new DateTimeImmutable('@' . $value))
                ->setTimezone(new DateTimeZone(date_default_timezone_get()));
        }

        return new DateTimeImmutable((string) $value);
    }

    private function normalizeTimeText(string $timeText): string
    {
        $trimmed = trim($timeText);

        if (preg_match('/^\d{2}:\d{2}$/', $trimmed) === 1) {
            return $trimmed . ':00';
        }

        return $trimmed;
    }
}
