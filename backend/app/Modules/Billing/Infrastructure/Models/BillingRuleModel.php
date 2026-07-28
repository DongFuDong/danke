<?php

declare(strict_types=1);

namespace App\Modules\Billing\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class BillingRuleModel extends Model
{
    protected $table = 'billing_rules';

    protected $guarded = [];

    protected $casts = [
        'store_id' => 'integer',
        'category_id' => 'integer',
        'room_id' => 'integer',
        'version' => 'integer',
        'effective_from' => 'datetime',
        'effective_to' => 'datetime',
        'enabled_flag' => 'boolean',
        'priority' => 'integer',
        'meta' => 'array',
    ];
}
