<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceCommand extends Model
{
    protected $table = 'device_commands';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'command_no',
        'command_type',
        'gateway_code',
        'request_source',
        'status',
        'idempotency_key',
        'device_id',
        'gateway_id',
        'store_id',
        'room_id',
        'order_id',
        'order_no',
        'business_payload_json',
        'command_payload_json',
        'failure_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'device_id' => 'integer',
            'gateway_id' => 'integer',
            'store_id' => 'integer',
            'room_id' => 'integer',
            'order_id' => 'integer',
            'business_payload_json' => 'array',
            'command_payload_json' => 'array',
        ];
    }
}
