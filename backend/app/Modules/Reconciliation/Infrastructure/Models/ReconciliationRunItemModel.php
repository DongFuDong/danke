<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class ReconciliationRunItemModel extends Model
{
    protected $table = 'reconciliation_run_items';

    protected $guarded = [];
}
