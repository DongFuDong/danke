<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceMediaRecord extends Model
{
    protected $table = 'device_media_records';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'device_id',
        'store_id',
        'room_id',
        'log_id',
        'alert_work_item_id',
        'record_type',
        'record_url',
        'cover_url',
        'vendor_record_no',
        'start_at',
        'end_at',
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
            'log_id' => 'integer',
            'alert_work_item_id' => 'integer',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'metadata_json' => 'array',
        ];
    }
}
