<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application\Listeners;

use App\Modules\Booking\Domain\Events\BookingNearStart;
use App\Modules\Notification\Application\Services\OrderNotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

final class SendUserBookingNearStartNotificationListener implements ShouldQueue
{
    public function __construct(
        private readonly OrderNotificationDispatcher $dispatcher,
    ) {
    }

    public function handle(BookingNearStart $event): void
    {
        $this->dispatcher->dispatchUserBookingNearStart($event);
    }
}
