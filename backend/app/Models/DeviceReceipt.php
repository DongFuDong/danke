<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceReceipt extends Model
{
    protected $table = 'device_receipts';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'device_id',
        'receipt_no',
        'source_type',
        'identity_hash',
        'command_no',
        'message_id',
        'serial',
        'vendor_request_no',
        'device_sn',
        'raw_payload_json',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'device_id' => 'integer',
            'raw_payload_json' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
