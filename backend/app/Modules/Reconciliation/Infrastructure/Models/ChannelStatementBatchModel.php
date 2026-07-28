<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class ChannelStatementBatchModel extends Model
{
    protected $table = 'channel_statement_batches';

    protected $guarded = [];
}
