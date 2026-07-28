<?php

declare(strict_types=1);

namespace App\Modules\Billing\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class BillingDetailModel extends Model
{
    protected $table = 'billing_details';

    protected $guarded = [];

    protected $casts = [
        'duration_seconds' => 'integer',
        'sort_order' => 'integer',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'detail_payload' => 'array',
    ];
}
