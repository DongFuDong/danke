<?php

declare(strict_types=1);

namespace App\Modules\DataAnalysis\Application\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DailyRankingQueryService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listStoreRanking(
        CarbonImmutable $date,
        string $metricCode = 'revenue_amount',
        string $ownerScopeType = 'platform',
        int $ownerScopeId = 0,
        int $limit = 10,
    ): array {
        return $this->listRanking($date, 'store_ranking', 'store', $metricCode, $ownerScopeType, $ownerScopeId, $limit);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listFranchiseeRanking(
        CarbonImmutable $date,
        string $metricCode = 'revenue_amount',
        int $limit = 10,
    ): array {
        return $this->listRanking($date, 'franchisee_ranking', 'franchisee', $metricCode, 'platform', 0, $limit);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listRanking(
        CarbonImmutable $date,
        string $detailType,
        string $subjectType,
        string $metricCode,
        string $ownerScopeType,
        int $ownerScopeId,
        int $limit,
    ): array {
        if (! Schema::hasTable('report_daily_details')) {
            return [];
        }

        return DB::table('report_daily_details')
            ->where('stat_date', $date->format('Y-m-d'))
            ->where('owner_scope_type', $ownerScopeType)
            ->where('owner_scope_id', $ownerScopeId)
            ->where('detail_type', $detailType)
            ->where('subject_type', $subjectType)
            ->where('metric_code', $metricCode)
            ->orderByDesc('metric_value')
            ->limit(max(1, $limit))
            ->get()
            ->map(static function (object $row): array {
                return [
                    'stat_date' => (string) $row->stat_date,
                    'subject_type' => (string) $row->subject_type,
                    'subject_id' => (int) $row->subject_id,
                    'subject_name' => (string) $row->subject_name,
                    'metric_code' => (string) $row->metric_code,
                    'metric_value' => (float) $row->metric_value,
                    'payload_json' => is_string($row->payload_json)
                        ? json_decode($row->payload_json, true, 512, JSON_THROW_ON_ERROR)
                        : ($row->payload_json ?? []),
                ];
            })
            ->all();
    }
}
