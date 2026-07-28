<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class AnalysisAlertEventModel extends Model
{
    protected $table = 'analysis_alert_events';

    protected $guarded = [];
}
