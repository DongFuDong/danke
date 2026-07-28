<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class RefundEvidenceModel extends Model
{
    protected $table = 'refund_evidences';

    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
    ];
}
