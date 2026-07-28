<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

use App\Modules\MerchantAccount\Application\Mappers\LegacyStaffStoreMapper;
use App\Modules\MerchantAccount\Application\Services\MerchantDataScopeService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminBookingQueryService
{
    public function __construct(
        private ?MerchantDataScopeService $merchantDataScopeService = null,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function listReservations(array $filters = [], array $context = []): array
    {
        if (! Schema::hasTable('reservations')) {
            return [
                'items' => [],
                'meta' => ['total' => 0, 'page' => 1, 'page_size' => 20],
                'summary' => $this->emptySummary(),
                'scope_guard' => $this->scopeGuard($filters, $context),
                'blocked_reason' => 'reservations table not found',
            ];
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = min(100, max(1, (int) ($filters['page_size'] ?? 20)));
        $query = DB::table('reservations')
            ->leftJoin('rooms', 'rooms.id', '=', 'reservations.room_id')
            ->leftJoin('stores', 'stores.id', '=', 'reservations.store_id')
            ->select([
                'reservations.*',
                'rooms.name as room_name',
                'stores.name as store_name',
            ]);

        $this->applyReservationFilters($query, $filters, $context);

        $total = (int) (clone $query)->count('reservations.id');
        $items = $query
            ->orderByDesc('reservations.start_at')
            ->orderByDesc('reservations.id')
            ->forPage($page, $pageSize)
            ->get()
            ->map(fn (object $row): array => $this->serializeReservation($row))
            ->values()
            ->all();

        return [
            'items' => $items,
            'meta' => [
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
            ],
            'summary' => $this->reservationSummary($filters, $context),
            'supported_filters' => $this->reservationFilters(),
            'scope_guard' => $this->scopeGuard($filters, $context),
        ];
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function getReservationDetail(string $reservationNo, array $context = []): array
    {
        $row = $this->findReservationRow($reservationNo);
        if ($row === null) {
            abort(404, '预约不存在。');
        }

        return [
            'detail' => $this->serializeReservation($row),
            'slots' => $this->reservationSlots($reservationNo),
            'event_logs' => $this->listReservationEvents($reservationNo, $context)['items'],
            'payment_refund_logs' => $this->listPaymentRefundLogs($reservationNo, $context)['items'],
            'reschedule_records' => $this->listRescheduleRecords($reservationNo, $context)['items'],
            'device_command_records' => $this->listDeviceCommandRecords($reservationNo, $context)['items'],
            'occupancy_sources' => $this->reservationOccupancySources($reservationNo),
            'scope_guard' => $this->scopeGuard(['reservation_no' => $reservationNo], $context),
            'concept_note' => '未来预约标记来自预约/占用锁时间线；当前房态来自房态投影，两者需要分别排查。',
        ];
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function listReservationEvents(string $reservationNo, array $context = []): array
    {
        $items = [];

        $reservation = $this->findReservationRow($reservationNo);
        if ($reservation !== null) {
            $items[] = $this->timelineItem('created', '预约创建', $reservation->created_at, [
                'status' => $reservation->status,
            ]);
            if ($reservation->paid_at !== null) {
                $items[] = $this->timelineItem('paid', '预约支付成功', $reservation->paid_at);
            }
            if ($reservation->converted_at !== null) {
                $items[] = $this->timelineItem('converted', '预约转正式订单', $reservation->converted_at);
            }
            if (in_array((string) $reservation->status, ['cancelled', 'canceled'], true)) {
                $items[] = $this->timelineItem('cancelled', '预约已取消', $reservation->updated_at);
            }
        }

        foreach ($this->bookingLocksByReservation($reservationNo) as $lock) {
            $items[] = $this->timelineItem('booking_lock_' . $lock['status'], '占用锁：' . $lock['status'], $lock['created_at'] ?? null, $lock);
        }

        return [
            'reservation_no' => $reservationNo,
            'items' => array_values(array_filter($items)),
            'scope_guard' => $this->scopeGuard(['reservation_no' => $reservationNo], $context),
        ];
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function listPaymentRefundLogs(string $reservationNo, array $context = []): array
    {
        $items = [];
        $reservation = $this->findReservationRow($reservationNo);
        if ($reservation !== null) {
            $paymentSnapshot = $this->decodeJson($reservation->payment_snapshot);
            if ($paymentSnapshot !== null) {
                $items[] = [
                    'type' => 'payment_snapshot',
                    'status' => $reservation->paid_at !== null ? 'paid' : 'pending',
                    'occurred_at' => $reservation->paid_at,
                    'payload' => $paymentSnapshot,
                ];
            }
        }

        return [
            'reservation_no' => $reservationNo,
            'items' => $items,
            'scope_guard' => $this->scopeGuard(['reservation_no' => $reservationNo], $context),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function listTransferLogs(array $filters = [], array $context = []): array
    {
        if (! Schema::hasTable('reservations')) {
            return ['items' => [], 'total' => 0, 'scope_guard' => $this->scopeGuard($filters, $context)];
        }

        $query = DB::table('reservations')
            ->whereNotNull('converted_at');
        $this->applyReservationFilters($query, $filters, $context);

        $items = $query->orderByDesc('converted_at')->limit(100)->get()
            ->map(fn (object $row): array => [
                'reservation_no' => (string) $row->reservation_no,
                'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
                'status' => (string) $row->status,
                'converted_at' => $row->converted_at,
                'start_at' => $row->start_at,
                'end_at' => $row->end_at,
            ])
            ->values()
            ->all();

        return [
            'items' => $items,
            'total' => count($items),
            'scope_guard' => $this->scopeGuard($filters, $context),
        ];
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function listRescheduleRecords(string $reservationNo, array $context = []): array
    {
        $items = [];
        $reservation = $this->findReservationRow($reservationNo);
        if ($reservation !== null && $reservation->original_end_at !== null && $reservation->original_end_at !== $reservation->end_at) {
            $items[] = [
                'type' => 'end_time_changed',
                'before_end_at' => $reservation->original_end_at,
                'after_end_at' => $reservation->end_at,
                'updated_at' => $reservation->updated_at,
                'source' => 'reservations.original_end_at',
            ];
        }

        return [
            'reservation_no' => $reservationNo,
            'items' => $items,
            'scope_guard' => $this->scopeGuard(['reservation_no' => $reservationNo], $context),
        ];
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function listDeviceCommandRecords(string $reservationNo, array $context = []): array
    {
        $items = [];
        foreach ($this->bookingLocksByReservation($reservationNo) as $lock) {
            $items[] = [
                'type' => 'booking_lock',
                'command_status' => $lock['status'],
                'lock_no' => $lock['lock_no'],
                'source' => $lock['source'],
                'room_id' => $lock['room_id'],
                'start_at' => $lock['block_start_at'],
                'end_at' => $lock['block_end_at'],
                'meta' => $lock['meta'],
            ];
        }

        return [
            'reservation_no' => $reservationNo,
            'items' => $items,
            'scope_guard' => $this->scopeGuard(['reservation_no' => $reservationNo], $context),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $context
     */
    private function applyReservationFilters(Builder $query, array $filters, array $context = []): void
    {
        foreach (['store_id', 'room_id', 'status', 'reservation_no'] as $key) {
            if (isset($filters[$key]) && $filters[$key] !== '') {
                $key === 'store_id' || $key === 'room_id'
                    ? $query->where('reservations.' . $key, (int) $filters[$key])
                    : $query->where('reservations.' . $key, (string) $filters[$key]);
            }
        }

        if (isset($filters['keyword']) && $filters['keyword'] !== '') {
            $keyword = '%' . str_replace(['%', '_'], ['\\%', '\\_'], (string) $filters['keyword']) . '%';
            $query->where(function (Builder $builder) use ($keyword): void {
                $builder->where('reservations.reservation_no', 'like', $keyword)
                    ->orWhere('reservations.order_type', 'like', $keyword);
            });
        }

        if (isset($filters['date_from']) && $filters['date_from'] !== '') {
            $query->where('reservations.start_at', '>=', (string) $filters['date_from'] . ' 00:00:00');
        }

        if (isset($filters['date_to']) && $filters['date_to'] !== '') {
            $query->where('reservations.start_at', '<=', (string) $filters['date_to'] . ' 23:59:59');
        }

        $scope = $this->scopeGuard($filters, $context);
        if (($scope['merchant_store_scope_only'] ?? false) && ($scope['effective_store_ids'] ?? []) !== []) {
            $query->whereIn('reservations.store_id', $scope['effective_store_ids']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeReservation(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'reservation_no' => (string) $row->reservation_no,
            'member_id' => $this->nullableInt($row->member_id),
            'store_id' => $this->nullableInt($row->store_id),
            'store_name' => $row->store_name ?? null,
            'room_id' => $this->nullableInt($row->room_id),
            'room_name' => $row->room_name ?? null,
            'origin_room_id' => $this->nullableInt($row->origin_room_id),
            'status' => (string) $row->status,
            'status_text' => $this->statusText((string) $row->status),
            'order_type' => $row->order_type,
            'pay_type' => $row->pay_type,
            'start_at' => $row->start_at,
            'end_at' => $row->end_at,
            'original_end_at' => $row->original_end_at,
            'paid_at' => $row->paid_at,
            'converted_at' => $row->converted_at,
            'price_snapshot' => $this->decodeJson($row->price_snapshot),
            'payment_snapshot' => $this->decodeJson($row->payment_snapshot),
            'active_price_rule_snapshot' => $this->decodeJson($row->active_price_rule_snapshot),
            'meta' => $this->decodeJson($row->meta),
            'created_at' => $row->created_at,
            'updated_at' => $row->updated_at,
            'future_marker' => [
                'is_future_reservation' => $row->start_at !== null && strtotime((string) $row->start_at) >= time(),
                'source' => 'reservations.start_at',
            ],
        ];
    }

    /**
     * @return object|null
     */
    private function findReservationRow(string $reservationNo): ?object
    {
        if (! Schema::hasTable('reservations')) {
            return null;
        }

        return DB::table('reservations')
            ->leftJoin('rooms', 'rooms.id', '=', 'reservations.room_id')
            ->leftJoin('stores', 'stores.id', '=', 'reservations.store_id')
            ->where('reservations.reservation_no', $reservationNo)
            ->select([
                'reservations.*',
                'rooms.name as room_name',
                'stores.name as store_name',
            ])
            ->first();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function reservationSlots(string $reservationNo): array
    {
        if (! Schema::hasTable('reservation_slots')) {
            return [];
        }

        return DB::table('reservation_slots')
            ->where('reservation_no', $reservationNo)
            ->orderBy('start_at')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'room_id' => $this->nullableInt($row->room_id),
                'status' => (string) $row->status,
                'start_at' => $row->start_at,
                'end_at' => $row->end_at,
                'duration_seconds' => $this->nullableInt($row->duration_seconds),
                'amount_snapshot' => $this->decodeJson($row->amount_snapshot),
                'meta' => $this->decodeJson($row->meta),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function bookingLocksByReservation(string $reservationNo): array
    {
        if (! Schema::hasTable('booking_locks')) {
            return [];
        }

        return DB::table('booking_locks')
            ->where('reservation_no', $reservationNo)
            ->orderByDesc('id')
            ->get()
            ->map(fn (object $row): array => [
                'lock_no' => (string) $row->lock_no,
                'reservation_no' => $row->reservation_no,
                'source_no' => $row->source_no,
                'promoted_order_no' => $row->promoted_order_no,
                'store_id' => $this->nullableInt($row->store_id),
                'room_id' => $this->nullableInt($row->room_id),
                'status' => (string) $row->status,
                'lock_type' => (string) $row->lock_type,
                'block_start_at' => $row->block_start_at,
                'block_end_at' => $row->block_end_at,
                'hold_expires_at' => $row->hold_expires_at,
                'confirmed_at' => $row->confirmed_at,
                'released_at' => $row->released_at,
                'source' => (string) $row->source,
                'meta' => $this->decodeJson($row->meta),
                'created_at' => $row->created_at,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function reservationOccupancySources(string $reservationNo): array
    {
        $sources = [];
        foreach ($this->bookingLocksByReservation($reservationNo) as $lock) {
            $sources[] = [
                'source' => 'booking_lock',
                'status' => $lock['status'],
                'room_id' => $lock['room_id'],
                'start_at' => $lock['block_start_at'],
                'end_at' => $lock['block_end_at'],
                'meta' => [
                    'lock_no' => $lock['lock_no'],
                    'promoted_order_no' => $lock['promoted_order_no'],
                ],
            ];
        }

        foreach ($this->reservationSlots($reservationNo) as $slot) {
            $sources[] = [
                'source' => 'reservation_slot',
                'status' => $slot['status'],
                'room_id' => $slot['room_id'],
                'start_at' => $slot['start_at'],
                'end_at' => $slot['end_at'],
                'meta' => ['slot_id' => $slot['id']],
            ];
        }

        return $sources;
    }

    /**
     * @return array<string, int>
     */
    private function reservationSummary(array $filters, array $context): array
    {
        if (! Schema::hasTable('reservations')) {
            return $this->emptySummary();
        }

        $query = DB::table('reservations');
        $this->applyReservationFilters($query, $filters, $context);
        $rows = $query->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->get();
        $summary = $this->emptySummary();

        foreach ($rows as $row) {
            $status = (string) $row->status;
            $total = (int) $row->total;
            $summary['reservation_total'] += $total;
            if (in_array($status, ['cancelled', 'canceled'], true)) {
                $summary['cancelled_total'] += $total;
            }
            if (in_array($status, ['refund_pending', 'refund_processing'], true)) {
                $summary['refund_pending_total'] += $total;
            }
        }

        return $summary;
    }

    /**
     * @return array<string, int>
     */
    private function emptySummary(): array
    {
        return [
            'reservation_total' => 0,
            'cancelled_total' => 0,
            'refund_pending_total' => 0,
            'transfer_failed_total' => 0,
        ];
    }

    /**
     * @param list<string> $extra
     * @return list<array<string, string>>
     */
    private function reservationFilters(array $extra = []): array
    {
        $filters = [
            ['key' => 'store_id', 'label' => '门店'],
            ['key' => 'room_id', 'label' => '房间'],
            ['key' => 'status', 'label' => '预约状态'],
            ['key' => 'keyword', 'label' => '关键词'],
            ['key' => 'date_from', 'label' => '开始日期'],
            ['key' => 'date_to', 'label' => '结束日期'],
        ];

        foreach ($extra as $key) {
            $filters[] = [
                'key' => $key,
                'label' => ucwords(str_replace('_', ' ', $key)),
            ];
        }

        return $filters;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function timelineItem(string $type, string $title, mixed $occurredAt, array $payload = []): ?array
    {
        if ($occurredAt === null || $occurredAt === '') {
            return null;
        }

        return [
            'type' => $type,
            'title' => $title,
            'occurred_at' => $occurredAt,
            'payload' => $payload,
        ];
    }

    private function statusText(string $status): string
    {
        return [
            'pending_payment' => '待支付',
            'paid' => '已支付',
            'confirmed' => '已确认',
            'cancelled' => '已取消',
            'canceled' => '已取消',
            'converted' => '已转单',
            'completed' => '已完成',
            'refund_pending' => '退款中',
        ][$status] ?? $status;
    }

    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function scopeGuard(array $filters = [], array $context = []): array
    {
        $surface = $this->resolveSurface($context);
        $requestedStoreId = $this->readNullableInt($filters['store_id'] ?? $context['requested_store_id'] ?? null);
        $merchantDataScope = null;
        $effectiveStoreIds = [];

        if ($surface === 'merchant') {
            $merchantScopeResult = $this->merchantDataScopeService()->resolveVisibleStores([
                'merchant_user_id' => $context['merchant_user_id'] ?? null,
                'membership_identifier' => $context['membership_identifier'] ?? null,
                'franchisee_id' => $context['franchisee_id'] ?? null,
                'current_store_id' => $context['current_store_id'] ?? null,
                'requested_store_id' => $requestedStoreId,
                'data_scope_version' => $context['data_scope_version'] ?? 1,
                'store_scopes' => $context['store_scopes'] ?? [],
                'visible_store_ids' => $context['visible_store_ids'] ?? [],
                'franchisee_store_ids' => $context['franchisee_store_ids'] ?? [],
                'agent_authorized_store_ids' => $context['agent_authorized_store_ids'] ?? [],
                'scope_mode' => $context['scope_mode'] ?? null,
            ]);

            $merchantDataScope = $merchantScopeResult->toArray();
            $effectiveStoreIds = $requestedStoreId !== null && $merchantScopeResult->requestedStoreAllowed
                ? [$requestedStoreId]
                : $merchantScopeResult->visibleStoreIds;
        }

        return [
            'surface' => $surface,
            'merchant_store_scope_only' => $surface === 'merchant',
            'platform_can_query_cross_franchisee' => $surface === 'platform',
            'requested_store_id' => $requestedStoreId,
            'effective_store_ids' => $effectiveStoreIds,
            'merchant_data_scope' => $merchantDataScope,
        ];
    }

    private function merchantDataScopeService(): MerchantDataScopeService
    {
        if ($this->merchantDataScopeService === null) {
            $this->merchantDataScopeService = new MerchantDataScopeService(
                new LegacyStaffStoreMapper(),
            );
        }

        return $this->merchantDataScopeService;
    }

    /**
     * @param array<string, mixed> $context
     */
    private function resolveSurface(array $context): string
    {
        $surface = strtolower((string) ($context['surface'] ?? 'platform'));

        return str_contains($surface, 'merchant') ? 'merchant' : 'platform';
    }

    private function readNullableInt(mixed $value): ?int
    {
        return $this->nullableInt($value);
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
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
