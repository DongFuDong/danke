<?php

declare(strict_types=1);

namespace App\Modules\Billing\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class PriceTimeRangeModel extends Model
{
    protected $table = 'price_time_ranges';

    protected $guarded = [];

    protected $casts = [
        'billing_rule_id' => 'integer',
        'weekday' => 'integer',
        'package_minutes' => 'integer',
        'minimum_charge_duration_seconds' => 'integer',
        'waiver_duration_minutes' => 'array',
        'duration_seconds' => 'integer',
        'sort_order' => 'integer',
        'enabled_flag' => 'boolean',
        'legacy_wash_price_id' => 'integer',
        'meta' => 'array',
    ];
}
