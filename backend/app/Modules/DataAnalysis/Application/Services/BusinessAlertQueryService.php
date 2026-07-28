<?php

declare(strict_types=1);

namespace App\Modules\DataAnalysis\Application\Services;

use App\Shared\Support\LegacyAdminPreviewRepository;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BusinessAlertQueryService
{
    public function __construct(
        private readonly ?LegacyAdminPreviewRepository $legacyAdminPreviewRepository = null,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function list(array $filters = []): array
    {
        if ($this->shouldUseLegacyPreview()) {
            return $this->legacyPreview()->listAlerts($filters);
        }

        if (! Schema::hasTable('business_alerts')) {
            return [
                'items' => [],
                'meta' => [
                    'page' => 1,
                    'page_size' => 20,
                    'total' => 0,
                ],
                'status_summary' => [
                    'total' => 0,
                    'pending' => 0,
                    'ignored' => 0,
                    'recovered' => 0,
                ],
            ];
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(1, min(100, (int) ($filters['page_size'] ?? 20)));
        $baseQuery = $this->baseQuery();
        $this->applyFilters($baseQuery, $filters);

        $total = (clone $baseQuery)->count('business_alerts.id');
        $rows = $baseQuery
            ->orderByDesc('business_alerts.last_detected_at')
            ->orderByDesc('business_alerts.id')
            ->forPage($page, $pageSize)
            ->get();

        $statusSummary = [
            'total' => (int) $total,
            'pending' => 0,
            'ignored' => 0,
            'recovered' => 0,
        ];

        $summaryQuery = DB::table('business_alerts');
        $this->applyFilters($summaryQuery, $filters);
        $summaryRows = $summaryQuery
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->get();

        foreach ($summaryRows as $summaryRow) {
            $statusSummary[(string) $summaryRow->status] = (int) $summaryRow->aggregate_count;
        }

        return [
            'items' => $rows->map(fn (object $row): array => $this->mapRow($row))->all(),
            'meta' => [
                'page' => $page,
                'page_size' => $pageSize,
                'total' => (int) $total,
            ],
            'status_summary' => $statusSummary,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(int $alertId): array
    {
        if ($this->shouldUseLegacyPreview()) {
            $detail = $this->legacyPreview()->getAlertDetail($alertId);

            return $detail !== []
                ? $detail
                : ['status' => 'not_found', 'alert_id' => $alertId];
        }

        if (! Schema::hasTable('business_alerts')) {
            return ['status' => 'not_found', 'alert_id' => $alertId];
        }

        $row = $this->baseQuery()
            ->where('business_alerts.id', $alertId)
            ->first();

        if ($row === null) {
            return ['status' => 'not_found', 'alert_id' => $alertId];
        }

        $payload = $this->decodeJson($row->payload_json);
        $healthScore = null;
        if (Schema::hasTable('store_health_scores') && $row->store_id !== null && $row->latest_stat_date !== null) {
            $score = DB::table('store_health_scores')
                ->where('store_id', (int) $row->store_id)
                ->where('stat_date', (string) $row->latest_stat_date)
                ->first();

            if ($score !== null) {
                $healthScore = [
                    'stat_date' => (string) $score->stat_date,
                    'store_id' => (int) $score->store_id,
                    'total_score' => (float) $score->total_score,
                    'revenue_score' => (float) $score->revenue_score,
                    'refund_score' => (float) $score->refund_score,
                    'device_score' => (float) $score->device_score,
                    'cleaning_score' => (float) $score->cleaning_score,
                    'utilization_score' => (float) $score->utilization_score,
                    'payload_json' => $this->decodeJson($score->payload_json),
                ];
            }
        }

        $deviceWorkItems = [];
        if (Schema::hasTable('device_alert_work_items') && $row->store_id !== null) {
            $deviceWorkItems = DB::table('device_alert_work_items')
                ->where('store_id', (int) $row->store_id)
                ->orderByDesc('last_seen_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'device_id', 'room_id', 'alert_code', 'alert_level', 'status', 'summary', 'last_seen_at'])
                ->map(static fn (object $item): array => [
                    'id' => (int) $item->id,
                    'device_id' => $item->device_id !== null ? (int) $item->device_id : null,
                    'room_id' => $item->room_id !== null ? (int) $item->room_id : null,
                    'alert_code' => (string) $item->alert_code,
                    'alert_level' => (string) $item->alert_level,
                    'status' => (string) $item->status,
                    'summary' => (string) ($item->summary ?? ''),
                    'last_seen_at' => $item->last_seen_at !== null ? (string) $item->last_seen_at : null,
                ])
                ->all();
        }

        return [
            'id' => (int) $row->id,
            'alert_key' => (string) $row->alert_key,
            'rule' => [
                'code' => (string) $row->rule_code,
                'name' => (string) $row->rule_name,
                'type' => (string) $row->rule_type,
                'subject_type' => (string) $row->rule_subject_type,
                'config_json' => $this->decodeJson($row->rule_config_json),
            ],
            'status' => (string) $row->status,
            'severity' => (string) $row->severity,
            'title' => (string) $row->title,
            'summary' => (string) ($row->summary ?? ''),
            'first_detected_at' => $row->first_detected_at !== null ? (string) $row->first_detected_at : null,
            'last_detected_at' => $row->last_detected_at !== null ? (string) $row->last_detected_at : null,
            'resolved_at' => $row->resolved_at !== null ? (string) $row->resolved_at : null,
            'latest_stat_date' => $row->latest_stat_date !== null ? (string) $row->latest_stat_date : null,
            'subject' => [
                'type' => (string) $row->subject_type,
                'id' => (int) $row->subject_id,
                'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                'store_name' => $row->store_name !== null ? (string) $row->store_name : null,
                'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
                'room_name' => $row->room_name !== null ? (string) $row->room_name : null,
            ],
            'payload_json' => $payload,
            'store_health_score' => $healthScore,
            'related_device_work_items' => $deviceWorkItems,
            'room_summary' => $row->room_id !== null ? [
                'room_id' => (int) $row->room_id,
                'room_name' => $row->room_name !== null ? (string) $row->room_name : null,
            ] : null,
        ];
    }

    private function baseQuery(): Builder
    {
        return DB::table('business_alerts')
            ->leftJoin('alert_rules', 'alert_rules.rule_code', '=', 'business_alerts.rule_code')
            ->leftJoin('stores', 'stores.id', '=', 'business_alerts.store_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'business_alerts.room_id')
            ->select([
                'business_alerts.*',
                'alert_rules.rule_name',
                'alert_rules.rule_type',
                'alert_rules.subject_type as rule_subject_type',
                'alert_rules.config_json as rule_config_json',
                'stores.name as store_name',
                'rooms.name as room_name',
            ]);
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['status']) && is_string($filters['status']) && $filters['status'] !== '') {
            $query->where('business_alerts.status', $filters['status']);
        }

        if (isset($filters['rule_code']) && is_string($filters['rule_code']) && $filters['rule_code'] !== '') {
            $query->where('business_alerts.rule_code', $filters['rule_code']);
        }

        if (isset($filters['severity']) && is_string($filters['severity']) && $filters['severity'] !== '') {
            $query->where('business_alerts.severity', $filters['severity']);
        }

        if (isset($filters['store_id']) && is_numeric($filters['store_id'])) {
            $query->where('business_alerts.store_id', (int) $filters['store_id']);
        }

        if (isset($filters['subject_type']) && is_string($filters['subject_type']) && $filters['subject_type'] !== '') {
            $query->where('business_alerts.subject_type', $filters['subject_type']);
        }

        if (isset($filters['date_from']) && is_string($filters['date_from']) && $filters['date_from'] !== '') {
            $query->whereDate('business_alerts.latest_stat_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to']) && is_string($filters['date_to']) && $filters['date_to'] !== '') {
            $query->whereDate('business_alerts.latest_stat_date', '<=', $filters['date_to']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRow(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'alert_key' => (string) $row->alert_key,
            'rule_code' => (string) $row->rule_code,
            'rule_name' => (string) $row->rule_name,
            'subject_type' => (string) $row->subject_type,
            'subject_id' => (int) $row->subject_id,
            'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
            'store_name' => $row->store_name !== null ? (string) $row->store_name : null,
            'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
            'room_name' => $row->room_name !== null ? (string) $row->room_name : null,
            'severity' => (string) $row->severity,
            'status' => (string) $row->status,
            'title' => (string) $row->title,
            'summary' => (string) ($row->summary ?? ''),
            'first_detected_at' => $row->first_detected_at !== null ? (string) $row->first_detected_at : null,
            'last_detected_at' => $row->last_detected_at !== null ? (string) $row->last_detected_at : null,
            'resolved_at' => $row->resolved_at !== null ? (string) $row->resolved_at : null,
            'latest_stat_date' => $row->latest_stat_date !== null ? (string) $row->latest_stat_date : null,
            'payload_json' => $this->decodeJson($row->payload_json),
        ];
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

    private function shouldUseLegacyPreview(): bool
    {
        return $this->legacyPreview()->hasLegacyStoreData()
            && (! Schema::hasTable('business_alerts') || DB::table('business_alerts')->count() === 0);
    }

    private function legacyPreview(): LegacyAdminPreviewRepository
    {
        return $this->legacyAdminPreviewRepository ?? app(LegacyAdminPreviewRepository::class);
    }
}
