<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class ReconciliationRunModel extends Model
{
    protected $table = 'reconciliation_runs';

    protected $guarded = [];
}
