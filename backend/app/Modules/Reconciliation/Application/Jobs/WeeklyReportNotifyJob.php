<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Application\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class WeeklyReportNotifyJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $weekKey,
    ) {
    }

    public function handle(): void
    {
        // Skeleton only. Weekly report notification will be implemented later.
    }
}
