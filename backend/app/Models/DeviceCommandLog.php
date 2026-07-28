<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceCommandLog extends Model
{
    protected $table = 'device_command_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'command_id',
        'command_no',
        'log_type',
        'from_status',
        'to_status',
        'message',
        'payload_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'command_id' => 'integer',
            'payload_json' => 'array',
        ];
    }
}
