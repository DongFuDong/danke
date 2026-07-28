<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceAlertWorkItem extends Model
{
    protected $table = 'device_alert_work_items';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'device_alert_id',
        'device_id',
        'store_id',
        'room_id',
        'alert_code',
        'alert_level',
        'status',
        'summary',
        'assigned_to',
        'assigned_name',
        'ignored_reason',
        'closed_note',
        'resolved_at',
        'last_seen_at',
        'payload_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'device_alert_id' => 'integer',
            'device_id' => 'integer',
            'store_id' => 'integer',
            'room_id' => 'integer',
            'assigned_to' => 'integer',
            'resolved_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'payload_json' => 'array',
        ];
    }
}
