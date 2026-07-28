<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceDiagnosticCase extends Model
{
    protected $table = 'device_diagnostic_cases';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'device_id',
        'store_id',
        'room_id',
        'case_no',
        'case_type',
        'status',
        'summary',
        'opened_by',
        'closed_by',
        'opened_at',
        'closed_at',
        'payload_json',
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
            'opened_by' => 'integer',
            'closed_by' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'payload_json' => 'array',
        ];
    }
}
