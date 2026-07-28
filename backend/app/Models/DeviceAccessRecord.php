<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceAccessRecord extends Model
{
    protected $table = 'device_access_records';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'device_id',
        'store_id',
        'room_id',
        'order_id',
        'order_no',
        'result_code',
        'result_status',
        'person_name',
        'credential_type',
        'credential_value',
        'captured_media_id',
        'abnormal_reason',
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
            'captured_media_id' => 'integer',
            'payload_json' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
