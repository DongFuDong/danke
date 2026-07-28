<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class ReconciliationDifferenceModel extends Model
{
    protected $table = 'reconciliation_differences';

    protected $guarded = [];
}
