<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceReconciliationItem extends Model
{
    protected $table = 'device_reconciliation_items';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'run_id',
        'device_id',
        'command_no',
        'alert_work_item_id',
        'anomaly_code',
        'severity',
        'status',
        'summary',
        'payload_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'run_id' => 'integer',
            'device_id' => 'integer',
            'alert_work_item_id' => 'integer',
            'payload_json' => 'array',
        ];
    }
}
