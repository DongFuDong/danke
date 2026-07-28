<?php

declare(strict_types=1);

namespace App\Shared\Queue\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReportDailyRecordJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $businessDate,
        public ?int $storeId = null,
        public ?int $orderId = null,
        public ?string $orderNo = null,
        public string $triggerEvent = '',
        public array $context = [],
    ) {
    }

    public function handle(): void
    {
        // Skeleton only. Daily reporting will be implemented in a later task.
    }
}
