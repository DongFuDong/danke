<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

use DateInterval;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminBookingAvailabilityService
{
    public function __construct(
        private readonly ?TimeSlotService $timeSlotService = null,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listRules(array $filters = []): array
    {
        if (! Schema::hasTable('booking_rules')) {
            return $this->emptyRulesResponse($filters, 'booking_rules table not found');
        }

        $query = DB::table('booking_rules');

        foreach (['store_id', 'room_id', 'rule_key', 'rule_scope', 'source'] as $key) {
            if (isset($filters[$key]) && $filters[$key] !== '') {
                $key === 'store_id' || $key === 'room_id'
                    ? $query->where($key, (int) $filters[$key])
                    : $query->where($key, (string) $filters[$key]);
            }
        }

        if (isset($filters['enabled_flag']) && $filters['enabled_flag'] !== '') {
            $query->where('enabled_flag', filter_var($filters['enabled_flag'], FILTER_VALIDATE_BOOLEAN));
        }

        $items = $query
            ->orderBy('store_id')
            ->orderBy('room_id')
            ->orderBy('rule_key')
            ->orderByDesc('id')
            ->get()
            ->map(fn (object $row): array => $this->serializeRule($row))
            ->values()
            ->all();

        return [
            'items' => $items,
            'total' => count($items),
            'filters' => $filters,
            'supported_rule_keys' => $this->supportedRuleKeys(),
            'rule_groups' => [
                'availability' => ['business_hours', 'slot_interval_minutes', 'slot_duration_minutes', 'cleaning_buffer_minutes'],
                'blocked_ranges' => ['blacklist_ranges', 'special_day_ranges'],
                'display' => ['booking_notice'],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createRule(array $payload): array
    {
        return $this->saveRule(null, $payload);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateRule(int $ruleId, array $payload): array
    {
        return $this->saveRule($ruleId, $payload);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function probeAvailability(array $payload): array
    {
        $roomId = (int) ($payload['room_id'] ?? 0);
        $storeId = (int) ($payload['store_id'] ?? 0);
        $startAt = $this->toDateTime($payload['start_at'] ?? 'now');
        $endAt = $this->toDateTime($payload['end_at'] ?? $startAt->add(new DateInterval('PT60M')));

        $roomProfile = $this->roomProfile($roomId);
        $rules = $this->rulesForProbe($storeId, $roomId, $startAt);
        $occupancySources = $this->occupancySources($storeId, $roomId, $startAt, $endAt);
        $ruleBlocks = $this->ruleBlockedRanges($rules, $storeId, $roomId, $startAt, $endAt);
        $allBlocks = array_values(array_merge($occupancySources, $ruleBlocks));

        $criteria = [
            'store_id' => $storeId ?: ($roomProfile['store_id'] ?? 0),
            'room_id' => $roomId,
            'start_at' => $startAt->format('Y-m-d H:i:s'),
            'end_at' => $endAt->format('Y-m-d H:i:s'),
            'booking_rules' => $rules,
            'room_profile' => $roomProfile,
            'occupied_ranges' => $allBlocks,
        ];

        $availability = $this->timeSlotService()->assertSlotAvailable($criteria);

        return [
            'status' => ($availability['available'] ?? false) ? 'available' : 'blocked',
            'available' => (bool) ($availability['available'] ?? false),
            'store_id' => $criteria['store_id'],
            'room_id' => $roomId,
            'start_at' => $startAt->format('Y-m-d H:i:s'),
            'end_at' => $endAt->format('Y-m-d H:i:s'),
            'unavailable_reason' => $availability['unavailable_reason'] ?? null,
            'conflict_rules' => $availability['conflict_rules'] ?? [],
            'blocking_sources' => $allBlocks,
            'room_state' => $roomProfile['current_state'] ?? null,
            'future_reservation_is_not_room_state' => true,
            'concept_note' => '未来预约标记来自 reservation/booking lock 时间线；当前房态来自 room_status_projections，二者不是同一概念。',
            'rule_snapshot' => $rules,
            'availability' => $availability,
            'checked_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function alerts(array $filters = []): array
    {
        $storeId = $this->nullableInt($filters['store_id'] ?? null);
        $roomId = $this->nullableInt($filters['room_id'] ?? null);
        $items = array_values(array_merge(
            $this->staleHeldLocks($storeId, $roomId),
            $this->convertedReservationsStillLocking($storeId, $roomId),
            $this->roomStateOccupancyMismatch($storeId, $roomId),
        ));

        return [
            'items' => $items,
            'total' => count($items),
            'summary' => [
                'critical' => count(array_filter($items, static fn (array $item): bool => $item['level'] === 'critical')),
                'warning' => count(array_filter($items, static fn (array $item): bool => $item['level'] === 'warning')),
            ],
            'filters' => $filters,
            'checked_at' => now()->toDateTimeString(),
            'watch_items' => [
                '续时后 booking_locks 未延长',
                '取消后 booking_locks 未释放',
                '已转单预约仍阻塞可约时段',
                '当前房态使用中但无订单/预约占用来源',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function saveRule(?int $ruleId, array $payload): array
    {
        if (! Schema::hasTable('booking_rules')) {
            abort(500, 'booking_rules table not found.');
        }

        $now = now();
        $row = [
            'store_id' => $this->nullableInt($payload['store_id'] ?? null),
            'room_id' => $this->nullableInt($payload['room_id'] ?? null),
            'rule_key' => (string) $payload['rule_key'],
            'rule_scope' => (string) ($payload['rule_scope'] ?? (($payload['room_id'] ?? null) ? 'room' : 'store')),
            'rule_value' => $this->encodeJson($payload['rule_value'] ?? null),
            'enabled_flag' => (bool) ($payload['enabled_flag'] ?? true),
            'effective_start_at' => $payload['effective_start_at'] ?? null,
            'effective_end_at' => $payload['effective_end_at'] ?? null,
            'source' => (string) ($payload['source'] ?? 'manual'),
            'meta' => $this->encodeJson($payload['meta'] ?? ['admin_surface' => 'reservation_center']),
            'updated_at' => $now,
        ];

        if ($ruleId === null) {
            $row['created_at'] = $now;
            $ruleId = (int) DB::table('booking_rules')->insertGetId($row);
        } else {
            DB::table('booking_rules')->where('id', $ruleId)->update($row);
        }

        $saved = DB::table('booking_rules')->where('id', $ruleId)->first();
        if ($saved === null) {
            abort(404, '预约规则不存在。');
        }

        return $this->serializeRule($saved);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyRulesResponse(array $filters, string $reason): array
    {
        return [
            'items' => [],
            'total' => 0,
            'filters' => $filters,
            'supported_rule_keys' => $this->supportedRuleKeys(),
            'blocked_reason' => $reason,
        ];
    }

    /**
     * @return list<string>
     */
    private function supportedRuleKeys(): array
    {
        return [
            'business_hours',
            'slot_interval_minutes',
            'slot_duration_minutes',
            'cleaning_buffer_minutes',
            'blacklist_ranges',
            'special_day_ranges',
            'booking_notice',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeRule(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'store_id' => $this->nullableInt($row->store_id),
            'room_id' => $this->nullableInt($row->room_id),
            'rule_key' => (string) $row->rule_key,
            'rule_scope' => (string) $row->rule_scope,
            'rule_value' => $this->decodeJson($row->rule_value),
            'enabled_flag' => (bool) $row->enabled_flag,
            'effective_start_at' => $row->effective_start_at,
            'effective_end_at' => $row->effective_end_at,
            'source' => (string) $row->source,
            'meta' => $this->decodeJson($row->meta),
            'updated_at' => $row->updated_at,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function roomProfile(int $roomId): array
    {
        if ($roomId <= 0 || ! Schema::hasTable('rooms')) {
            return [];
        }

        $query = DB::table('rooms')
            ->leftJoin('room_status_projections', 'room_status_projections.room_id', '=', 'rooms.id')
            ->where('rooms.id', $roomId);

        $row = $query
            ->select([
                'rooms.id',
                'rooms.store_id',
                'rooms.name',
                'rooms.enabled_flag',
                DB::raw("COALESCE(room_status_projections.current_state, 'IDLE') as current_state"),
                'room_status_projections.current_order_id',
                'room_status_projections.last_changed_at',
            ])
            ->first();

        return $row ? (array) $row : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function rulesForProbe(int $storeId, int $roomId, DateTimeImmutable $moment): array
    {
        if (! Schema::hasTable('booking_rules')) {
            return [];
        }

        $rows = DB::table('booking_rules')
            ->where('enabled_flag', 1)
            ->where(function ($query) use ($storeId): void {
                $query->whereNull('store_id');
                if ($storeId > 0) {
                    $query->orWhere('store_id', $storeId);
                }
            })
            ->where(function ($query) use ($roomId): void {
                $query->whereNull('room_id');
                if ($roomId > 0) {
                    $query->orWhere('room_id', $roomId);
                }
            })
            ->where(function ($query) use ($moment): void {
                $text = $moment->format('Y-m-d H:i:s');
                $query->whereNull('effective_start_at')->orWhere('effective_start_at', '<=', $text);
            })
            ->where(function ($query) use ($moment): void {
                $text = $moment->format('Y-m-d H:i:s');
                $query->whereNull('effective_end_at')->orWhere('effective_end_at', '>=', $text);
            })
            ->orderBy('room_id')
            ->orderBy('store_id')
            ->orderBy('id')
            ->get();

        $rules = [];
        foreach ($rows as $row) {
            $rules[(string) $row->rule_key] = $this->decodeJson($row->rule_value);
        }

        return $rules;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function occupancySources(int $storeId, int $roomId, DateTimeImmutable $startAt, DateTimeImmutable $endAt): array
    {
        return array_values(array_merge(
            $this->bookingLockSources($storeId, $roomId, $startAt, $endAt),
            $this->reservationSources($storeId, $roomId, $startAt, $endAt),
            $this->reservationSlotSources($roomId, $startAt, $endAt),
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function bookingLockSources(int $storeId, int $roomId, DateTimeImmutable $startAt, DateTimeImmutable $endAt): array
    {
        if (! Schema::hasTable('booking_locks')) {
            return [];
        }

        $query = DB::table('booking_locks')
            ->where('room_id', $roomId)
            ->whereIn('status', ['held', 'promoted'])
            ->where('block_start_at', '<', $endAt->format('Y-m-d H:i:s'))
            ->where('block_end_at', '>', $startAt->format('Y-m-d H:i:s'));

        if ($storeId > 0) {
            $query->where(function ($builder) use ($storeId): void {
                $builder->whereNull('store_id')->orWhere('store_id', $storeId);
            });
        }

        return $query->orderBy('block_start_at')->get()
            ->map(fn (object $row): array => $this->blockSource(
                'booking_lock',
                (string) $row->status,
                (int) $row->room_id,
                $row->block_start_at,
                $row->block_end_at,
                [
                    'lock_no' => $row->lock_no,
                    'reservation_no' => $row->reservation_no,
                    'promoted_order_no' => $row->promoted_order_no,
                    'lock_type' => $row->lock_type,
                ],
            ))
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function reservationSources(int $storeId, int $roomId, DateTimeImmutable $startAt, DateTimeImmutable $endAt): array
    {
        if (! Schema::hasTable('reservations')) {
            return [];
        }

        $query = DB::table('reservations')
            ->where('room_id', $roomId)
            ->whereNotIn('status', ['cancelled', 'canceled', 'completed', 'finished', 'refunded'])
            ->where('start_at', '<', $endAt->format('Y-m-d H:i:s'))
            ->where('end_at', '>', $startAt->format('Y-m-d H:i:s'));

        if ($storeId > 0) {
            $query->where('store_id', $storeId);
        }

        return $query->orderBy('start_at')->get()
            ->map(fn (object $row): array => $this->blockSource(
                'reservation',
                (string) $row->status,
                (int) $row->room_id,
                $row->start_at,
                $row->end_at,
                [
                    'reservation_no' => $row->reservation_no,
                    'converted_at' => $row->converted_at,
                ],
            ))
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function reservationSlotSources(int $roomId, DateTimeImmutable $startAt, DateTimeImmutable $endAt): array
    {
        if (! Schema::hasTable('reservation_slots')) {
            return [];
        }

        return DB::table('reservation_slots')
            ->where('room_id', $roomId)
            ->whereNotIn('status', ['cancelled', 'canceled', 'completed', 'finished', 'refunded'])
            ->where('start_at', '<', $endAt->format('Y-m-d H:i:s'))
            ->where('end_at', '>', $startAt->format('Y-m-d H:i:s'))
            ->orderBy('start_at')
            ->get()
            ->map(fn (object $row): array => $this->blockSource(
                'reservation_slot',
                (string) $row->status,
                (int) $row->room_id,
                $row->start_at,
                $row->end_at,
                [
                    'reservation_no' => $row->reservation_no,
                    'reservation_id' => $row->reservation_id,
                ],
            ))
            ->values()
            ->all();
    }

    /**
     * @param array<string, mixed> $rules
     * @return list<array<string, mixed>>
     */
    private function ruleBlockedRanges(array $rules, int $storeId, int $roomId, DateTimeImmutable $startAt, DateTimeImmutable $endAt): array
    {
        $ranges = [];
        foreach (['blacklist_ranges' => 'blacklist_range', 'special_day_ranges' => 'special_day_range'] as $ruleKey => $source) {
            $rawRanges = is_array($rules[$ruleKey] ?? null) ? $rules[$ruleKey] : [];
            foreach ($rawRanges as $range) {
                if (! is_array($range)) {
                    continue;
                }

                $rangeStart = $this->rangeStart($range, $startAt);
                $rangeEnd = $this->rangeEnd($range, $rangeStart);
                if ($rangeStart < $endAt && $rangeEnd > $startAt) {
                    $ranges[] = $this->blockSource(
                        $source,
                        'blocked',
                        (int) ($range['room_id'] ?? $roomId),
                        $rangeStart,
                        $rangeEnd,
                        [
                            'store_id' => $range['store_id'] ?? $storeId,
                            'reason' => $range['reason'] ?? null,
                            'rule_key' => $ruleKey,
                        ],
                    );
                }
            }
        }

        return $ranges;
    }

    /**
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    private function blockSource(string $source, string $status, int $roomId, mixed $startAt, mixed $endAt, array $meta = []): array
    {
        $start = $this->toDateTime($startAt);
        $end = $this->toDateTime($endAt);

        return [
            'source' => $source,
            'status' => $status,
            'room_id' => $roomId,
            'start_at' => $start->format('Y-m-d H:i:s'),
            'end_at' => $end->format('Y-m-d H:i:s'),
            'meta' => $meta,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function staleHeldLocks(?int $storeId, ?int $roomId): array
    {
        if (! Schema::hasTable('booking_locks')) {
            return [];
        }

        $query = DB::table('booking_locks')
            ->where('status', 'held')
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<', now()->subMinutes(5));

        if ($storeId !== null) {
            $query->where('store_id', $storeId);
        }
        if ($roomId !== null) {
            $query->where('room_id', $roomId);
        }

        return $query->orderBy('hold_expires_at')->limit(50)->get()
            ->map(fn (object $row): array => [
                'code' => 'stale_held_lock',
                'level' => 'critical',
                'title' => '超时未释放占用锁',
                'room_id' => (int) $row->room_id,
                'store_id' => $this->nullableInt($row->store_id),
                'reservation_no' => $row->reservation_no,
                'source_no' => $row->source_no,
                'time_range' => [$row->block_start_at, $row->block_end_at],
                'suggestion' => '检查支付超时任务或手动释放 booking lock。',
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function convertedReservationsStillLocking(?int $storeId, ?int $roomId): array
    {
        if (! Schema::hasTable('reservations') || ! Schema::hasTable('booking_locks')) {
            return [];
        }

        $query = DB::table('reservations')
            ->join('booking_locks', 'booking_locks.reservation_no', '=', 'reservations.reservation_no')
            ->whereNotNull('reservations.converted_at')
            ->where('booking_locks.status', 'held');

        if ($storeId !== null) {
            $query->where('reservations.store_id', $storeId);
        }
        if ($roomId !== null) {
            $query->where('reservations.room_id', $roomId);
        }

        return $query->select([
            'reservations.store_id',
            'reservations.room_id',
            'reservations.reservation_no',
            'reservations.converted_at',
            'booking_locks.lock_no',
            'booking_locks.block_start_at',
            'booking_locks.block_end_at',
        ])->limit(50)->get()
            ->map(fn (object $row): array => [
                'code' => 'converted_reservation_still_held',
                'level' => 'warning',
                'title' => '已转单预约仍保持临时占用',
                'room_id' => (int) $row->room_id,
                'store_id' => $this->nullableInt($row->store_id),
                'reservation_no' => $row->reservation_no,
                'lock_no' => $row->lock_no,
                'time_range' => [$row->block_start_at, $row->block_end_at],
                'suggestion' => '确认支付成功后占用锁是否应 promote 为正式占用。',
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function roomStateOccupancyMismatch(?int $storeId, ?int $roomId): array
    {
        if (! Schema::hasTable('room_status_projections')) {
            return [];
        }

        $query = DB::table('room_status_projections')
            ->whereIn('current_state', ['IN_USE', 'USING', 'OCCUPIED']);

        if ($roomId !== null) {
            $query->where('room_id', $roomId);
        }

        if ($storeId !== null && Schema::hasTable('rooms')) {
            $query->join('rooms', 'rooms.id', '=', 'room_status_projections.room_id')
                ->where('rooms.store_id', $storeId)
                ->select('room_status_projections.*', 'rooms.store_id');
        } else {
            $query->select('room_status_projections.*');
        }

        return $query->limit(50)->get()
            ->filter(function (object $row): bool {
                if (! Schema::hasTable('booking_locks')) {
                    return false;
                }

                return ! DB::table('booking_locks')
                    ->where('room_id', (int) $row->room_id)
                    ->whereIn('status', ['held', 'promoted'])
                    ->where('block_end_at', '>', now())
                    ->exists();
            })
            ->map(fn (object $row): array => [
                'code' => 'room_state_without_future_lock',
                'level' => 'warning',
                'title' => '当前房态使用中但缺少预约占用来源',
                'room_id' => (int) $row->room_id,
                'store_id' => isset($row->store_id) ? $this->nullableInt($row->store_id) : null,
                'state' => $row->current_state,
                'suggestion' => '核对订单房态同步与预约/续时占用同步。',
            ])
            ->values()
            ->all();
    }

    /**
     * @param array<string, mixed> $range
     */
    private function rangeStart(array $range, DateTimeImmutable $fallback): DateTimeImmutable
    {
        if (isset($range['start_at'])) {
            return $this->toDateTime($range['start_at']);
        }

        $date = (string) ($range['date'] ?? $fallback->format('Y-m-d'));
        $time = (string) ($range['start_time'] ?? '00:00:00');

        return $this->toDateTime($date . ' ' . $this->normalizeTime($time));
    }

    /**
     * @param array<string, mixed> $range
     */
    private function rangeEnd(array $range, DateTimeImmutable $rangeStart): DateTimeImmutable
    {
        if (isset($range['end_at'])) {
            return $this->toDateTime($range['end_at']);
        }

        $date = (string) ($range['date'] ?? $rangeStart->format('Y-m-d'));
        $time = (string) ($range['end_time'] ?? '23:59:59');
        $end = $this->toDateTime($date . ' ' . $this->normalizeTime($time));

        return $end <= $rangeStart ? $end->add(new DateInterval('P1D')) : $end;
    }

    private function normalizeTime(string $time): string
    {
        return preg_match('/^\d{2}:\d{2}$/', $time) === 1 ? $time . ':00' : $time;
    }

    private function timeSlotService(): TimeSlotService
    {
        return $this->timeSlotService ?? new TimeSlotService();
    }

    private function toDateTime(mixed $value): DateTimeImmutable
    {
        if ($value instanceof DateTimeImmutable) {
            return $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return new DateTimeImmutable($value->format('Y-m-d H:i:s'));
        }

        if (is_int($value)) {
            return new DateTimeImmutable('@' . $value);
        }

        return new DateTimeImmutable((string) $value);
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function encodeJson(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function decodeJson(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return $value;
        }

        try {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $value;
        }
    }
}
