<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceReconciliationRun extends Model
{
    protected $table = 'device_reconciliation_runs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'run_no',
        'scope_type',
        'scope_id',
        'status',
        'summary',
        'started_at',
        'finished_at',
        'payload_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope_id' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'payload_json' => 'array',
        ];
    }
}
