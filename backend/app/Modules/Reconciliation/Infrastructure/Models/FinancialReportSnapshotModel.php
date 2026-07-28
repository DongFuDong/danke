<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialReportSnapshotModel extends Model
{
    protected $table = 'financial_report_snapshots';

    protected $guarded = [];
}
