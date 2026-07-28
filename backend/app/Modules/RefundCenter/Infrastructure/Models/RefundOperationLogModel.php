<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class RefundOperationLogModel extends Model
{
    protected $table = 'refund_operation_logs';

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
    ];
}
