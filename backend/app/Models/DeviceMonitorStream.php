<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceMonitorStream extends Model
{
    protected $table = 'device_monitor_streams';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'device_id',
        'store_id',
        'room_id',
        'stream_type',
        'vendor_code',
        'play_url',
        'expires_at',
        'stream_status',
        'metadata_json',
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
            'expires_at' => 'datetime',
            'metadata_json' => 'array',
        ];
    }
}
