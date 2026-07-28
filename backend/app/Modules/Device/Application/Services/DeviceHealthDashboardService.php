<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Models\DeviceAlertWorkItem;
use App\Models\DeviceHealthDailyStat;
use App\Models\DeviceHealthHourlyStat;
use App\Models\DeviceStateSnapshot;
use App\Modules\Device\Domain\Enums\OnlineStatus;
use DateTimeImmutable;
use Illuminate\Support\Facades\Schema;

class DeviceHealthDashboardService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function dashboard(array $filters = []): array
    {
        $snapshots = Schema::hasTable('device_state_snapshots')
            ? DeviceStateSnapshot::query()->get()
            : collect();
        $total = $snapshots->count();
        $online = $snapshots->filter(
            static fn (DeviceStateSnapshot $snapshot): bool => (string) (($snapshot->getAttribute('snapshot_json')['online_status'] ?? 'unknown')) === OnlineStatus::ONLINE->value
        )->count();
        $offline = $snapshots->filter(
            static fn (DeviceStateSnapshot $snapshot): bool => (string) (($snapshot->getAttribute('snapshot_json')['online_status'] ?? 'unknown')) === OnlineStatus::OFFLINE->value
        )->count();
        $workbenchOpen = Schema::hasTable('device_alert_work_items')
            ? DeviceAlertWorkItem::query()->whereIn('status', [
                DeviceAlertWorkbenchService::STATUS_PENDING,
                DeviceAlertWorkbenchService::STATUS_PROCESSING,
            ])->count()
            : 0;

        return [
            'scope' => [
                'store_id' => $filters['store_id'] ?? null,
                'franchisee_id' => $filters['franchisee_id'] ?? null,
            ],
            'summary' => [
                'total_devices' => $total,
                'online_devices' => $online,
                'offline_devices' => $offline,
                'open_alerts' => $workbenchOpen,
                'online_rate' => $total > 0 ? round($online / $total, 4) : 0.0,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function healthReport(array $filters = []): array
    {
        $hourly = Schema::hasTable('device_health_hourly_stats')
            ? DeviceHealthHourlyStat::query()->orderByDesc('stat_hour')->limit(24)->get()->map(fn (DeviceHealthHourlyStat $row): array => $row->toArray())->all()
            : [];
        $daily = Schema::hasTable('device_health_daily_stats')
            ? DeviceHealthDailyStat::query()->orderByDesc('stat_date')->limit(30)->get()->map(fn (DeviceHealthDailyStat $row): array => $row->toArray())->all()
            : [];

        return [
            'generated_at' => (new DateTimeImmutable('now'))->format(DATE_ATOM),
            'filters' => $filters,
            'hourly' => $hourly,
            'daily' => $daily,
        ];
    }
}
