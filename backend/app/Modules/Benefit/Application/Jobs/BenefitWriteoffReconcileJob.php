<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Application\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BenefitWriteoffReconcileJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $sourceNo,
        public array $context = [],
    ) {
    }

    public function handle(): void
    {
        // Skeleton only. Benefit writeoff reconciliation will be implemented later.
    }
}
