<?php

declare(strict_types=1);

namespace App\Modules\DataAnalysis\Application\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BusinessAlertEvaluationService
{
    private const TIMEZONE = 'Asia/Shanghai';

    public function __construct(
        private readonly StoreHealthScoringService $storeHealthScoringService,
    ) {
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function evaluate(array $options = []): array
    {
        if (! Schema::hasTable('business_alerts') || ! Schema::hasTable('alert_rules')) {
            return [
                'stat_date' => $this->resolveDate($options)->format('Y-m-d'),
                'triggered_count' => 0,
                'recovered_count' => 0,
                'items' => [],
            ];
        }

        $date = $this->resolveDate($options);
        $stores = $this->resolveStores($options);
        $rules = $this->loadActiveRules();
        $triggered = [];

        foreach ($rules as $rule) {
            $ruleCode = (string) $rule['rule_code'];
            if ($ruleCode === 'revenue_drop_anomaly') {
                foreach ($this->evaluateRevenueDropAnomalies($date, $stores, $rule) as $item) {
                    $triggered[$item['alert_key']] = $item;
                }
            }

            if ($ruleCode === 'device_offline_alert') {
                foreach ($this->evaluateDeviceOfflineAlerts($date, $stores, $rule) as $item) {
                    $triggered[$item['alert_key']] = $item;
                }
            }

            if ($ruleCode === 'low_room_utilization_reminder') {
                foreach ($this->evaluateLowRoomUtilizationReminders($date, $stores, $rule) as $item) {
                    $triggered[$item['alert_key']] = $item;
                }
            }
        }

        return DB::transaction(function () use ($date, $options, $rules, $triggered): array {
            $existingAlerts = DB::table('business_alerts')
                ->whereIn('rule_code', array_column($rules, 'rule_code'))
                ->when(isset($options['store_id']) && is_numeric($options['store_id']), function ($query) use ($options) {
                    $query->where('store_id', (int) $options['store_id']);
                })
                ->get()
                ->keyBy('alert_key');

            $now = CarbonImmutable::now(self::TIMEZONE);
            $upserts = [];
            $items = [];

            foreach ($triggered as $alertKey => $payload) {
                $existing = $existingAlerts->get($alertKey);
                $status = $existing !== null && (string) $existing->status === 'ignored'
                    ? 'ignored'
                    : 'pending';

                $payloadJson = is_array($payload['payload_json']) ? $payload['payload_json'] : [];
                if ($existing !== null) {
                    $payloadJson['status_history'] = $this->appendStatusHistory(
                        $this->decodeJson($existing->payload_json),
                        fromStatus: (string) $existing->status,
                        toStatus: $status,
                        note: null,
                        changedAt: $now
                    );
                }

                $upserts[] = [
                    'alert_key' => $alertKey,
                    'rule_code' => $payload['rule_code'],
                    'subject_type' => $payload['subject_type'],
                    'subject_id' => $payload['subject_id'],
                    'store_id' => $payload['store_id'],
                    'room_id' => $payload['room_id'],
                    'severity' => $payload['severity'],
                    'status' => $status,
                    'title' => $payload['title'],
                    'summary' => $payload['summary'],
                    'first_detected_at' => $existing?->first_detected_at ?? $now->toDateTimeString(),
                    'last_detected_at' => $now->toDateTimeString(),
                    'resolved_at' => null,
                    'latest_stat_date' => $date->format('Y-m-d'),
                    'payload_json' => json_encode($payloadJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                    'created_at' => $existing?->created_at ?? $now->toDateTimeString(),
                    'updated_at' => $now->toDateTimeString(),
                ];

                $items[] = $payload + ['status' => $status];
            }

            if ($upserts !== []) {
                DB::table('business_alerts')->upsert(
                    $upserts,
                    ['alert_key'],
                    ['severity', 'status', 'title', 'summary', 'last_detected_at', 'resolved_at', 'latest_stat_date', 'payload_json', 'updated_at']
                );
            }

            $recoveredCount = 0;
            /** @var Collection<int, object> $openAlerts */
            $openAlerts = DB::table('business_alerts')
                ->whereIn('rule_code', array_column($rules, 'rule_code'))
                ->whereIn('status', ['pending', 'ignored'])
                ->when(isset($options['store_id']) && is_numeric($options['store_id']), function ($query) use ($options) {
                    $query->where('store_id', (int) $options['store_id']);
                })
                ->get();

            foreach ($openAlerts as $alert) {
                if (array_key_exists((string) $alert->alert_key, $triggered)) {
                    continue;
                }

                $payloadJson = $this->decodeJson($alert->payload_json);
                $payloadJson['status_history'] = $this->appendStatusHistory(
                    $payloadJson,
                    fromStatus: (string) $alert->status,
                    toStatus: 'recovered',
                    note: 'auto_recovered_after_rule_not_matched',
                    changedAt: $now
                );

                DB::table('business_alerts')
                    ->where('id', $alert->id)
                    ->update([
                        'status' => 'recovered',
                        'resolved_at' => $now->toDateTimeString(),
                        'latest_stat_date' => $date->format('Y-m-d'),
                        'payload_json' => json_encode($payloadJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                        'updated_at' => $now->toDateTimeString(),
                    ]);
                $recoveredCount++;
            }

            return [
                'stat_date' => $date->format('Y-m-d'),
                'triggered_count' => count($items),
                'recovered_count' => $recoveredCount,
                'items' => $items,
            ];
        });
    }

    /**
     * @param array<string, mixed> $rule
     * @param list<array{id:int,name:string}> $stores
     * @return list<array<string, mixed>>
     */
    private function evaluateRevenueDropAnomalies(CarbonImmutable $date, array $stores, array $rule): array
    {
        $config = $this->decodeJson($rule['config_json'] ?? []);
        $items = [];

        foreach ($stores as $store) {
            $score = $this->storeHealthScoringService->scoreStore($date, $store);
            $revenue = $score['payload_json']['factors']['revenue'] ?? [];
            $baselineAverage = (float) ($revenue['baseline_average_revenue'] ?? 0.0);
            $baselineDays = (int) ($revenue['baseline_days'] ?? 0);
            $ratio = $revenue['ratio'] ?? null;

            if ($baselineDays < (int) ($config['minimum_effective_days'] ?? 3) || $baselineAverage < (float) ($config['minimum_baseline_revenue'] ?? 100.0) || ! is_numeric($ratio)) {
                continue;
            }

            $ratioFloat = (float) $ratio;
            if ($ratioFloat >= (float) ($config['trigger_ratio'] ?? 0.70)) {
                continue;
            }

            $severity = $ratioFloat < (float) ($config['critical_ratio'] ?? 0.50) ? 'critical' : (string) ($rule['severity'] ?? 'warning');
            $items[] = [
                'alert_key' => $this->makeAlertKey((string) $rule['rule_code'], 'store', (int) $store['id']),
                'rule_code' => (string) $rule['rule_code'],
                'subject_type' => 'store',
                'subject_id' => (int) $store['id'],
                'store_id' => (int) $store['id'],
                'room_id' => null,
                'severity' => $severity,
                'title' => sprintf('门店营收异常下降：%s', (string) $store['name']),
                'summary' => sprintf(
                    '当日营收 %.2f，仅为近 %d 日均值 %.2f 的 %.2f%%',
                    (float) ($revenue['current_revenue'] ?? 0.0),
                    $baselineDays,
                    $baselineAverage,
                    $ratioFloat * 100
                ),
                'payload_json' => [
                    'rule' => $rule,
                    'store' => $store,
                    'current_revenue' => (float) ($revenue['current_revenue'] ?? 0.0),
                    'baseline_average_revenue' => $baselineAverage,
                    'baseline_days' => $baselineDays,
                    'ratio' => $ratioFloat,
                    'health_score' => $score['total_score'],
                ],
            ];
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $rule
     * @param list<array{id:int,name:string}> $stores
     * @return list<array<string, mixed>>
     */
    private function evaluateDeviceOfflineAlerts(CarbonImmutable $date, array $stores, array $rule): array
    {
        if (! Schema::hasTable('devices')) {
            return [];
        }

        $config = $this->decodeJson($rule['config_json'] ?? []);
        $reports = $this->loadDailyReportsForStores($date, array_column($stores, 'id'));
        $workItemsByStore = $this->loadDeviceAlertWorkItemsByStore(array_column($stores, 'id'));
        $items = [];

        foreach ($stores as $store) {
            $deviceStats = DB::table('devices')
                ->where('store_id', (int) $store['id'])
                ->where('status', 'active')
                ->selectRaw('COUNT(*) as total_devices')
                ->selectRaw("SUM(CASE WHEN online_status <> 'online' THEN 1 ELSE 0 END) as offline_devices")
                ->first();

            $totalDevices = (int) ($deviceStats->total_devices ?? 0);
            $offlineDevices = (int) ($deviceStats->offline_devices ?? 0);
            $onlineRate = (float) ($reports[(int) $store['id']]['device_online_rate'] ?? ($totalDevices > 0 ? (($totalDevices - $offlineDevices) / $totalDevices) : 0.0));

            if ($offlineDevices < (int) ($config['minimum_offline_devices'] ?? 1) || $onlineRate >= (float) ($config['trigger_online_rate'] ?? 0.95)) {
                continue;
            }

            $severity = $onlineRate < (float) ($config['critical_online_rate'] ?? 0.85) ? 'critical' : (string) ($rule['severity'] ?? 'warning');
            $items[] = [
                'alert_key' => $this->makeAlertKey((string) $rule['rule_code'], 'store', (int) $store['id']),
                'rule_code' => (string) $rule['rule_code'],
                'subject_type' => 'store',
                'subject_id' => (int) $store['id'],
                'store_id' => (int) $store['id'],
                'room_id' => null,
                'severity' => $severity,
                'title' => sprintf('门店设备离线预警：%s', (string) $store['name']),
                'summary' => sprintf('活跃设备 %d 台，离线 %d 台，在线率 %.2f%%', $totalDevices, $offlineDevices, $onlineRate * 100),
                'payload_json' => [
                    'rule' => $rule,
                    'store' => $store,
                    'total_devices' => $totalDevices,
                    'offline_devices' => $offlineDevices,
                    'online_rate' => round($onlineRate, 4),
                    'device_alert_work_items' => $workItemsByStore[(int) $store['id']] ?? [],
                ],
            ];
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $rule
     * @param list<array{id:int,name:string}> $stores
     * @return list<array<string, mixed>>
     */
    private function evaluateLowRoomUtilizationReminders(CarbonImmutable $date, array $stores, array $rule): array
    {
        if (! Schema::hasTable('rooms')) {
            return [];
        }

        $config = $this->decodeJson($rule['config_json'] ?? []);
        $storeIds = array_column($stores, 'id');
        $storeMap = [];
        foreach ($stores as $store) {
            $storeMap[(int) $store['id']] = $store;
        }

        $rooms = DB::table('rooms')
            ->whereIn('store_id', $storeIds)
            ->whereNull('deleted_at')
            ->when((bool) ($config['published_only'] ?? true), fn ($query) => $query->where('status', 'published'))
            ->when((bool) ($config['enabled_only'] ?? true), fn ($query) => $query->where('enabled_flag', 1))
            ->orderBy('store_id')
            ->orderBy('id')
            ->get(['id', 'store_id', 'name', 'status', 'enabled_flag']);

        $minutesByRoom = $this->calculateRoomUtilizationMinutes($date, $rooms->pluck('id')->all());
        $items = [];

        foreach ($rooms as $room) {
            $minutes = (int) ($minutesByRoom[(int) $room->id] ?? 0);
            $utilizationRate = min(1, round($minutes / 1440, 4));
            if ($utilizationRate >= (float) ($config['trigger_utilization_rate'] ?? 0.10)) {
                continue;
            }

            $store = $storeMap[(int) $room->store_id] ?? ['id' => (int) $room->store_id, 'name' => 'Store #'.(int) $room->store_id];
            $items[] = [
                'alert_key' => $this->makeAlertKey((string) $rule['rule_code'], 'room', (int) $room->id),
                'rule_code' => (string) $rule['rule_code'],
                'subject_type' => 'room',
                'subject_id' => (int) $room->id,
                'store_id' => (int) $room->store_id,
                'room_id' => (int) $room->id,
                'severity' => (string) ($rule['severity'] ?? 'warning'),
                'title' => sprintf('房间使用率偏低：%s', (string) $room->name),
                'summary' => sprintf('当日使用率 %.2f%%，累计使用 %d 分钟', $utilizationRate * 100, $minutes),
                'payload_json' => [
                    'rule' => $rule,
                    'store' => $store,
                    'room' => [
                        'id' => (int) $room->id,
                        'name' => (string) $room->name,
                        'status' => (string) $room->status,
                    ],
                    'utilization_rate' => $utilizationRate,
                    'used_minutes' => $minutes,
                    'available_minutes' => 1440,
                ],
            ];
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function resolveDate(array $options): CarbonImmutable
    {
        if (isset($options['date']) && is_string($options['date']) && $options['date'] !== '') {
            return CarbonImmutable::parse($options['date'], self::TIMEZONE)->startOfDay();
        }

        return CarbonImmutable::now(self::TIMEZONE)->subDay()->startOfDay();
    }

    /**
     * @param array<string, mixed> $options
     * @return list<array{id:int,name:string}>
     */
    private function resolveStores(array $options): array
    {
        $query = DB::table('stores')
            ->select(['id', 'name'])
            ->whereNull('deleted_at');

        if (isset($options['store_id']) && is_numeric($options['store_id'])) {
            $query->where('id', (int) $options['store_id']);
        }

        return $query->orderBy('id')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadActiveRules(): array
    {
        return DB::table('alert_rules')
            ->where('status', 'active')
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'rule_code' => (string) $row->rule_code,
                'rule_name' => (string) $row->rule_name,
                'rule_type' => (string) $row->rule_type,
                'subject_type' => (string) $row->subject_type,
                'severity' => (string) $row->severity,
                'status' => (string) $row->status,
                'config_json' => $this->decodeJson($row->config_json),
            ])->all();
    }

    /**
     * @param list<int> $storeIds
     * @return array<int, array<string, mixed>>
     */
    private function loadDailyReportsForStores(CarbonImmutable $date, array $storeIds): array
    {
        if ($storeIds === [] || ! Schema::hasTable('daily_reports')) {
            return [];
        }

        return DB::table('daily_reports')
            ->where('stat_date', $date->format('Y-m-d'))
            ->where('scope_type', 'store')
            ->whereIn('scope_id', $storeIds)
            ->get(['scope_id', 'device_online_rate', 'room_utilization_rate', 'revenue_amount', 'refund_amount'])
            ->mapWithKeys(static fn (object $row): array => [
                (int) $row->scope_id => [
                    'device_online_rate' => (float) $row->device_online_rate,
                    'room_utilization_rate' => (float) $row->room_utilization_rate,
                    'revenue_amount' => (float) $row->revenue_amount,
                    'refund_amount' => (float) $row->refund_amount,
                ],
            ])->all();
    }

    /**
     * @param list<int> $storeIds
     * @return array<int, list<array<string, mixed>>>
     */
    private function loadDeviceAlertWorkItemsByStore(array $storeIds): array
    {
        if ($storeIds === [] || ! Schema::hasTable('device_alert_work_items')) {
            return [];
        }

        $grouped = [];
        $rows = DB::table('device_alert_work_items')
            ->whereIn('store_id', $storeIds)
            ->whereIn('status', ['pending', 'processing', 'ignored'])
            ->orderByDesc('last_seen_at')
            ->orderByDesc('id')
            ->get(['id', 'store_id', 'device_id', 'room_id', 'alert_code', 'alert_level', 'status', 'summary', 'last_seen_at']);

        foreach ($rows as $row) {
            $storeId = (int) $row->store_id;
            $grouped[$storeId] ??= [];
            if (count($grouped[$storeId]) >= 3) {
                continue;
            }
            $grouped[$storeId][] = [
                'id' => (int) $row->id,
                'device_id' => $row->device_id !== null ? (int) $row->device_id : null,
                'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
                'alert_code' => (string) $row->alert_code,
                'alert_level' => (string) $row->alert_level,
                'status' => (string) $row->status,
                'summary' => (string) ($row->summary ?? ''),
                'last_seen_at' => $row->last_seen_at !== null ? (string) $row->last_seen_at : null,
            ];
        }

        return $grouped;
    }

    /**
     * @param list<int> $roomIds
     * @return array<int, int>
     */
    private function calculateRoomUtilizationMinutes(CarbonImmutable $date, array $roomIds): array
    {
        if ($roomIds === [] || ! Schema::hasTable('order_items')) {
            return [];
        }

        $startAt = $date->startOfDay();
        $endAt = $date->endOfDay();
        $minutes = [];

        $items = DB::table('order_items')
            ->whereIn('room_id', $roomIds)
            ->whereNotNull('start_at')
            ->whereNotNull('end_at')
            ->where('start_at', '<=', $endAt->toDateTimeString())
            ->where('end_at', '>=', $startAt->toDateTimeString())
            ->orderBy('room_id')
            ->get(['room_id', 'start_at', 'end_at']);

        foreach ($items as $item) {
            $roomId = (int) $item->room_id;
            $itemStart = CarbonImmutable::parse((string) $item->start_at, self::TIMEZONE);
            $itemEnd = CarbonImmutable::parse((string) $item->end_at, self::TIMEZONE);
            $effectiveStart = $itemStart->greaterThan($startAt) ? $itemStart : $startAt;
            $effectiveEnd = $itemEnd->lessThan($endAt) ? $itemEnd : $endAt;
            $diff = max(0, $effectiveStart->diffInMinutes($effectiveEnd));
            $minutes[$roomId] = min(1440, ($minutes[$roomId] ?? 0) + $diff);
        }

        return $minutes;
    }

    /**
     * @param array<string, mixed> $payload
     * @return list<array<string, mixed>>
     */
    private function appendStatusHistory(array $payload, string $fromStatus, string $toStatus, ?string $note, CarbonImmutable $changedAt): array
    {
        $history = is_array($payload['status_history'] ?? null) ? $payload['status_history'] : [];
        if ($fromStatus === $toStatus && $note === null) {
            return $history;
        }

        $history[] = [
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
            'changed_at' => $changedAt->toDateTimeString(),
        ];

        return $history;
    }

    private function makeAlertKey(string $ruleCode, string $subjectType, int $subjectId): string
    {
        return sprintf('%s:%s:%d', $ruleCode, $subjectType, $subjectId);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        }

        return [];
    }
}
