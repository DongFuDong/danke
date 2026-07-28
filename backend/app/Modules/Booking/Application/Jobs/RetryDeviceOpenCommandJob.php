<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RetryDeviceOpenCommandJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $orderNo,
        public array $context = [],
    ) {
    }

    public function handle(): void
    {
        // Skeleton only. Device open retry will be implemented later.
    }
}
