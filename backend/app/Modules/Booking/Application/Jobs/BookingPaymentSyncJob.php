<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BookingPaymentSyncJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $reservationNo,
        public string $paymentGroupNo,
        public array $context = [],
    ) {
    }

    public function handle(): void
    {
        // Skeleton only. Payment status synchronization will be implemented later.
    }
}
