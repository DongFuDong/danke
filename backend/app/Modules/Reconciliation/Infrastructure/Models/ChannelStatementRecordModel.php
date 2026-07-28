<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class ChannelStatementRecordModel extends Model
{
    protected $table = 'channel_statement_records';

    protected $guarded = [];
}
