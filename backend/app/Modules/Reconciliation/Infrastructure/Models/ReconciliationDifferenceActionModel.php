<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class ReconciliationDifferenceActionModel extends Model
{
    protected $table = 'reconciliation_difference_actions';

    protected $guarded = [];
}
