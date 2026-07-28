<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Jobs;

use App\Modules\Booking\Domain\Events\BookingStartDue;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Event;

class BookingStartDueDispatchJob implements ShouldQueue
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
        public array $context = [],
    ) {
    }

    public function handle(): void
    {
        Event::dispatch(new BookingStartDue(
            reservationNo: $this->reservationNo,
            context: $this->context,
        ));
    }
}
