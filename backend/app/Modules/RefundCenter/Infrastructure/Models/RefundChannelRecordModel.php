<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class RefundChannelRecordModel extends Model
{
    protected $table = 'refund_channel_records';

    protected $guarded = [];

    protected $casts = [
        'request_payload' => 'array',
        'response_payload' => 'array',
        'executed_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];
}
