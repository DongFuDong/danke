<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceHealthHourlyStat extends Model
{
    protected $table = 'device_health_hourly_stats';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'scope_type',
        'scope_id',
        'stat_hour',
        'total_devices',
        'online_devices',
        'offline_devices',
        'warning_alerts',
        'critical_alerts',
        'timeout_commands',
        'payload_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope_id' => 'integer',
            'stat_hour' => 'datetime',
            'total_devices' => 'integer',
            'online_devices' => 'integer',
            'offline_devices' => 'integer',
            'warning_alerts' => 'integer',
            'critical_alerts' => 'integer',
            'timeout_commands' => 'integer',
            'payload_json' => 'array',
        ];
    }
}
