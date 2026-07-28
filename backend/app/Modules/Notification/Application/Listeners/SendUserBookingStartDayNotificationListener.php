<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application\Listeners;

use App\Modules\Booking\Domain\Events\BookingStartDue;
use App\Modules\Notification\Application\Services\OrderNotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

final class SendUserBookingStartDayNotificationListener implements ShouldQueue
{
    public function __construct(
        private readonly OrderNotificationDispatcher $dispatcher,
    ) {
    }

    public function handle(BookingStartDue $event): void
    {
        $this->dispatcher->dispatchUserBookingStartDay($event);
    }
}
