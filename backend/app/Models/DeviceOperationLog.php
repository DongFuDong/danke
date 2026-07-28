<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceOperationLog extends Model
{
    protected $table = 'device_operation_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'operator_type',
        'operator_id',
        'operator_name',
        'device_id',
        'store_id',
        'room_id',
        'command_no',
        'action_code',
        'target_type',
        'target_id',
        'status',
        'note',
        'payload_json',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'operator_id' => 'integer',
            'device_id' => 'integer',
            'store_id' => 'integer',
            'room_id' => 'integer',
            'target_id' => 'integer',
            'payload_json' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
