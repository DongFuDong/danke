<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class MetricDefinitionModel extends Model
{
    protected $table = 'metric_definitions';

    protected $guarded = [];
}
