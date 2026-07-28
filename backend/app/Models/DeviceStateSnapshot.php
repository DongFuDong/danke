<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceStateSnapshot extends Model
{
    protected $table = 'device_state_snapshots';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'device_id',
        'snapshot_json',
        'cached_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'device_id' => 'integer',
            'snapshot_json' => 'array',
            'cached_at' => 'datetime',
        ];
    }
}
