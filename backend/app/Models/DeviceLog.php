<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceLog extends Model
{
    protected $table = 'device_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'device_id',
        'store_id',
        'room_id',
        'order_id',
        'order_no',
        'alert_work_item_id',
        'media_record_id',
        'access_record_id',
        'log_type',
        'source_type',
        'source_id',
        'status_code',
        'message',
        'projection_key',
        'payload_json',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'device_id' => 'integer',
            'store_id' => 'integer',
            'room_id' => 'integer',
            'order_id' => 'integer',
            'alert_work_item_id' => 'integer',
            'media_record_id' => 'integer',
            'access_record_id' => 'integer',
            'payload_json' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
