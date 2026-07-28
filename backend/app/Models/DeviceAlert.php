<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceAlert extends Model
{
    protected $table = 'device_alerts';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'alert_type',
        'alert_level',
        'device_id',
        'command_no',
        'receipt_no',
        'message',
        'context_json',
        'escalated',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'device_id' => 'integer',
            'context_json' => 'array',
            'escalated' => 'boolean',
            'occurred_at' => 'datetime',
        ];
    }
}
