<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialReportSnapshotItemModel extends Model
{
    protected $table = 'financial_report_snapshot_items';

    protected $guarded = [];
}
