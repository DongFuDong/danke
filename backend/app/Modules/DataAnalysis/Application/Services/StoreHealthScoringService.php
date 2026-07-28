<?php

declare(strict_types=1);

namespace App\Modules\DataAnalysis\Application\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StoreHealthScoringService
{
    private const TIMEZONE = 'Asia/Shanghai';

    private const CLEANING_SLA_MINUTES = 60;

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function score(array $options = []): array
    {
        if (! Schema::hasTable('store_health_scores') || ! Schema::hasTable('stores')) {
            return [
                'stat_date' => $this->resolveDate($options)->format('Y-m-d'),
                'store_count' => 0,
                'items' => [],
            ];
        }

        $date = $this->resolveDate($options);
        $stores = $this->resolveStores($options);
        $rows = [];
        $items = [];

        foreach ($stores as $store) {
            $score = $this->scoreStore($date, $store);
            $rows[] = [
                'stat_date' => $score['stat_date'],
                'store_id' => $score['store_id'],
                'total_score' => $score['total_score'],
                'revenue_score' => $score['revenue_score'],
                'refund_score' => $score['refund_score'],
                'device_score' => $score['device_score'],
                'cleaning_score' => $score['cleaning_score'],
                'utilization_score' => $score['utilization_score'],
                'payload_json' => json_encode($score['payload_json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $items[] = $score;
        }

        if ($rows !== []) {
            DB::table('store_health_scores')->upsert(
                $rows,
                ['stat_date', 'store_id'],
                ['total_score', 'revenue_score', 'refund_score', 'device_score', 'cleaning_score', 'utilization_score', 'payload_json', 'updated_at']
            );
        }

        return [
            'stat_date' => $date->format('Y-m-d'),
            'store_count' => count($items),
            'items' => $items,
        ];
    }

    /**
     * @param array<string, mixed> $store
     * @return array<string, mixed>
     */
    public function scoreStore(CarbonImmutable $date, array $store): array
    {
        $report = $this->findDailyReport($date, (int) $store['id']);
        $baseline = $this->resolveRevenueBaseline($date, (int) $store['id']);
        $revenueComponent = $this->buildRevenueComponent((float) $report['revenue_amount'], $baseline);
        $refundComponent = $this->buildRefundComponent((float) $report['revenue_amount'], (float) $report['refund_amount']);
        $deviceComponent = $this->buildDeviceComponent((float) $report['device_online_rate']);
        $cleaningMetrics = $this->calculateCleaningMetrics($date, (int) $store['id']);
        $cleaningComponent = $this->buildCleaningComponent($cleaningMetrics);
        $utilizationComponent = $this->buildUtilizationComponent((float) $report['room_utilization_rate']);

        $totalScore = round(
            $revenueComponent['score']
            + $refundComponent['score']
            + $deviceComponent['score']
            + $cleaningComponent['score']
            + $utilizationComponent['score'],
            2
        );

        return [
            'stat_date' => $date->format('Y-m-d'),
            'store_id' => (int) $store['id'],
            'store_name' => (string) $store['name'],
            'total_score' => $totalScore,
            'revenue_score' => $revenueComponent['score'],
            'refund_score' => $refundComponent['score'],
            'device_score' => $deviceComponent['score'],
            'cleaning_score' => $cleaningComponent['score'],
            'utilization_score' => $utilizationComponent['score'],
            'payload_json' => [
                'store' => [
                    'id' => (int) $store['id'],
                    'name' => (string) $store['name'],
                ],
                'factors' => [
                    'revenue' => $revenueComponent,
                    'refund' => $refundComponent,
                    'device' => $deviceComponent,
                    'cleaning' => $cleaningComponent + ['metrics' => $cleaningMetrics],
                    'utilization' => $utilizationComponent,
                ],
                'source_report' => $report,
            ],
        ];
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
     * @return array<string, mixed>
     */
    private function findDailyReport(CarbonImmutable $date, int $storeId): array
    {
        if (! Schema::hasTable('daily_reports')) {
            return $this->emptyDailyReport($date, $storeId);
        }

        $row = DB::table('daily_reports')
            ->where('stat_date', $date->format('Y-m-d'))
            ->where('scope_type', 'store')
            ->where('scope_id', $storeId)
            ->first();

        if ($row === null) {
            return $this->emptyDailyReport($date, $storeId);
        }

        return [
            'stat_date' => (string) $row->stat_date,
            'scope_type' => 'store',
            'scope_id' => $storeId,
            'order_count' => (int) $row->order_count,
            'paid_order_count' => (int) $row->paid_order_count,
            'refund_count' => (int) $row->refund_count,
            'revenue_amount' => (float) $row->revenue_amount,
            'refund_amount' => (float) $row->refund_amount,
            'net_revenue_amount' => (float) $row->net_revenue_amount,
            'room_utilization_rate' => (float) $row->room_utilization_rate,
            'device_online_rate' => (float) $row->device_online_rate,
            'payload_json' => $this->decodeJson($row->payload_json),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyDailyReport(CarbonImmutable $date, int $storeId): array
    {
        return [
            'stat_date' => $date->format('Y-m-d'),
            'scope_type' => 'store',
            'scope_id' => $storeId,
            'order_count' => 0,
            'paid_order_count' => 0,
            'refund_count' => 0,
            'revenue_amount' => 0.0,
            'refund_amount' => 0.0,
            'net_revenue_amount' => 0.0,
            'room_utilization_rate' => 0.0,
            'device_online_rate' => 0.0,
            'payload_json' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveRevenueBaseline(CarbonImmutable $date, int $storeId): array
    {
        if (! Schema::hasTable('daily_reports')) {
            return [
                'baseline_missing' => true,
                'days' => 0,
                'average_revenue' => 0.0,
                'series' => [],
            ];
        }

        $rows = DB::table('daily_reports')
            ->where('scope_type', 'store')
            ->where('scope_id', $storeId)
            ->whereBetween('stat_date', [
                $date->subDays(7)->format('Y-m-d'),
                $date->subDay()->format('Y-m-d'),
            ])
            ->orderBy('stat_date')
            ->get(['stat_date', 'revenue_amount']);

        $series = $rows->map(static fn (object $row): array => [
            'stat_date' => (string) $row->stat_date,
            'revenue_amount' => (float) $row->revenue_amount,
        ])->all();

        $days = count($series);
        $averageRevenue = $days > 0
            ? round(array_sum(array_column($series, 'revenue_amount')) / $days, 2)
            : 0.0;

        return [
            'baseline_missing' => $days < 3,
            'days' => $days,
            'average_revenue' => $averageRevenue,
            'series' => $series,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildRevenueComponent(float $currentRevenue, array $baseline): array
    {
        if (($baseline['baseline_missing'] ?? false) === true || (float) ($baseline['average_revenue'] ?? 0.0) <= 0.0) {
            return [
                'score' => 15.0,
                'current_revenue' => round($currentRevenue, 2),
                'baseline_average_revenue' => round((float) ($baseline['average_revenue'] ?? 0.0), 2),
                'ratio' => null,
                'baseline_missing' => true,
                'baseline_days' => (int) ($baseline['days'] ?? 0),
            ];
        }

        $ratio = round($currentRevenue / (float) $baseline['average_revenue'], 4);

        return [
            'score' => $this->scoreByThresholds($ratio, [
                ['threshold' => 1.00, 'score' => 20.0],
                ['threshold' => 0.90, 'score' => 18.0],
                ['threshold' => 0.80, 'score' => 16.0],
                ['threshold' => 0.70, 'score' => 12.0],
                ['threshold' => 0.50, 'score' => 8.0],
                ['threshold' => 0.01, 'score' => 4.0],
            ]),
            'current_revenue' => round($currentRevenue, 2),
            'baseline_average_revenue' => round((float) $baseline['average_revenue'], 2),
            'ratio' => $ratio,
            'baseline_missing' => false,
            'baseline_days' => (int) $baseline['days'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildRefundComponent(float $revenueAmount, float $refundAmount): array
    {
        if ($revenueAmount <= 0.0 && $refundAmount <= 0.0) {
            return [
                'score' => 20.0,
                'refund_rate' => 0.0,
                'revenue_amount' => round($revenueAmount, 2),
                'refund_amount' => round($refundAmount, 2),
            ];
        }

        if ($revenueAmount <= 0.0) {
            return [
                'score' => 0.0,
                'refund_rate' => 1.0,
                'revenue_amount' => round($revenueAmount, 2),
                'refund_amount' => round($refundAmount, 2),
            ];
        }

        $rate = round($refundAmount / $revenueAmount, 4);

        return [
            'score' => $this->scoreInverseThresholds($rate, [
                ['threshold' => 0.02, 'score' => 20.0],
                ['threshold' => 0.05, 'score' => 16.0],
                ['threshold' => 0.10, 'score' => 12.0],
                ['threshold' => 0.20, 'score' => 6.0],
            ]),
            'refund_rate' => $rate,
            'revenue_amount' => round($revenueAmount, 2),
            'refund_amount' => round($refundAmount, 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDeviceComponent(float $onlineRate): array
    {
        return [
            'score' => $this->scoreByThresholds($onlineRate, [
                ['threshold' => 0.99, 'score' => 20.0],
                ['threshold' => 0.95, 'score' => 18.0],
                ['threshold' => 0.90, 'score' => 14.0],
                ['threshold' => 0.85, 'score' => 10.0],
                ['threshold' => 0.70, 'score' => 5.0],
            ]),
            'online_rate' => round($onlineRate, 4),
        ];
    }

    /**
     * @param array<string, mixed> $metrics
     * @return array<string, mixed>
     */
    private function buildCleaningComponent(array $metrics): array
    {
        if ((int) $metrics['wait_clean_events'] === 0) {
            return [
                'score' => 20.0,
                'timely_rate' => 1.0,
                'wait_clean_events' => 0,
                'timely_completed_events' => 0,
                'untimely_events' => 0,
            ];
        }

        $rate = round((int) $metrics['timely_completed_events'] / (int) $metrics['wait_clean_events'], 4);

        return [
            'score' => $this->scoreByThresholds($rate, [
                ['threshold' => 0.98, 'score' => 20.0],
                ['threshold' => 0.90, 'score' => 18.0],
                ['threshold' => 0.80, 'score' => 15.0],
                ['threshold' => 0.60, 'score' => 10.0],
                ['threshold' => 0.01, 'score' => 5.0],
            ]),
            'timely_rate' => $rate,
            'wait_clean_events' => (int) $metrics['wait_clean_events'],
            'timely_completed_events' => (int) $metrics['timely_completed_events'],
            'untimely_events' => (int) $metrics['untimely_events'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildUtilizationComponent(float $utilizationRate): array
    {
        return [
            'score' => $this->scoreByThresholds($utilizationRate, [
                ['threshold' => 0.60, 'score' => 20.0],
                ['threshold' => 0.45, 'score' => 18.0],
                ['threshold' => 0.30, 'score' => 14.0],
                ['threshold' => 0.20, 'score' => 10.0],
                ['threshold' => 0.10, 'score' => 5.0],
            ]),
            'utilization_rate' => round($utilizationRate, 4),
        ];
    }

    /**
     * @return array<string, int|float|list<array<string, mixed>>>
     */
    private function calculateCleaningMetrics(CarbonImmutable $date, int $storeId): array
    {
        if (! Schema::hasTable('room_state_logs')) {
            return [
                'wait_clean_events' => 0,
                'timely_completed_events' => 0,
                'untimely_events' => 0,
                'average_completion_minutes' => 0.0,
                'pairs' => [],
            ];
        }

        $startAt = $date->startOfDay();
        $endAt = $date->endOfDay();
        $finishEndAt = $endAt->addMinutes(self::CLEANING_SLA_MINUTES);

        /** @var Collection<int, object> $logs */
        $logs = DB::table('room_state_logs')
            ->where('store_id', $storeId)
            ->whereIn('action', ['room_use_finished', 'room_clean_finished'])
            ->whereBetween('occurred_at', [$startAt->toDateTimeString(), $finishEndAt->toDateTimeString()])
            ->orderBy('room_id')
            ->orderBy('occurred_at')
            ->get(['room_id', 'action', 'occurred_at']);

        $queues = [];
        $pairs = [];
        $waitCleanEvents = 0;
        $timelyCompleted = 0;
        $durations = [];

        foreach ($logs as $log) {
            $occurredAt = CarbonImmutable::parse((string) $log->occurred_at, self::TIMEZONE);
            $roomId = (int) $log->room_id;

            if ((string) $log->action === 'room_use_finished' && $occurredAt->betweenIncluded($startAt, $endAt)) {
                $queues[$roomId] ??= [];
                $queues[$roomId][] = $occurredAt;
                $waitCleanEvents++;
                continue;
            }

            if ((string) $log->action !== 'room_clean_finished' || ! isset($queues[$roomId]) || $queues[$roomId] === []) {
                continue;
            }

            $waitStartedAt = array_shift($queues[$roomId]);
            $minutes = max(0, $waitStartedAt->diffInMinutes($occurredAt));
            $timely = $minutes <= self::CLEANING_SLA_MINUTES;
            if ($timely) {
                $timelyCompleted++;
            }
            $durations[] = $minutes;
            $pairs[] = [
                'room_id' => $roomId,
                'wait_started_at' => $waitStartedAt->toDateTimeString(),
                'clean_finished_at' => $occurredAt->toDateTimeString(),
                'duration_minutes' => $minutes,
                'within_sla' => $timely,
            ];
        }

        $unmatched = 0;
        foreach ($queues as $roomQueue) {
            $unmatched += count($roomQueue);
        }

        return [
            'wait_clean_events' => $waitCleanEvents,
            'timely_completed_events' => $timelyCompleted,
            'untimely_events' => max(0, $waitCleanEvents - $timelyCompleted),
            'average_completion_minutes' => $durations === [] ? 0.0 : round(array_sum($durations) / count($durations), 2),
            'unmatched_wait_events' => $unmatched,
            'pairs' => $pairs,
        ];
    }

    /**
     * @param list<array{threshold:float,score:float}> $thresholds
     */
    private function scoreByThresholds(float $value, array $thresholds): float
    {
        usort($thresholds, static fn (array $left, array $right): int => $right['threshold'] <=> $left['threshold']);

        foreach ($thresholds as $threshold) {
            if ($value >= $threshold['threshold']) {
                return $threshold['score'];
            }
        }

        return 0.0;
    }

    /**
     * @param list<array{threshold:float,score:float}> $thresholds
     */
    private function scoreInverseThresholds(float $value, array $thresholds): float
    {
        usort($thresholds, static fn (array $left, array $right): int => $left['threshold'] <=> $right['threshold']);

        foreach ($thresholds as $threshold) {
            if ($value <= $threshold['threshold']) {
                return $threshold['score'];
            }
        }

        return 0.0;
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
