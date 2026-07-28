<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceHealthDailyStat extends Model
{
    protected $table = 'device_health_daily_stats';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'scope_type',
        'scope_id',
        'stat_date',
        'total_devices',
        'online_rate',
        'recovered_alerts',
        'ignored_alerts',
        'reconciliation_anomalies',
        'payload_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope_id' => 'integer',
            'stat_date' => 'date',
            'total_devices' => 'integer',
            'online_rate' => 'float',
            'recovered_alerts' => 'integer',
            'ignored_alerts' => 'integer',
            'reconciliation_anomalies' => 'integer',
            'payload_json' => 'array',
        ];
    }
}
