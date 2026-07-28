<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommandCorrelation extends Model
{
    protected $table = 'command_correlations';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'command_no',
        'device_id',
        'message_id',
        'serial',
        'vendor_request_no',
        'device_sn',
        'recorded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'device_id' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }
}
