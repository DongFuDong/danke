<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class RefundOrderModel extends Model
{
    protected $table = 'refund_orders';

    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
        'needs_manual_compensation' => 'boolean',
        'reviewed_at' => 'datetime',
        'executed_at' => 'datetime',
        'closed_at' => 'datetime',
    ];
}
