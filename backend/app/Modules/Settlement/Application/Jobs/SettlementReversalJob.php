<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SettlementReversalJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $entryNo,
        public string $triggerEvent,
        public array $context = [],
    ) {
    }

    public function handle(): void
    {
        // Skeleton only. Settlement reversal will be implemented in a later task.
    }
}
