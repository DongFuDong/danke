<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class RefundItemModel extends Model
{
    protected $table = 'refund_items';

    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
    ];
}
