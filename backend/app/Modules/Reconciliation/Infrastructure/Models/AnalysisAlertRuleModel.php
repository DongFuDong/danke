<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class AnalysisAlertRuleModel extends Model
{
    protected $table = 'analysis_alert_rules';

    protected $guarded = [];
}
