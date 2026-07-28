<?php

declare(strict_types=1);

namespace App\Modules\Room\Application\Listeners;

use App\Modules\Order\Domain\Events\OrderCompleted;
use App\Modules\Room\Application\Services\OrderRoomStateCoordinator;

class SyncRoomStateWhenOrderCompletedListener
{
    public function __construct(
        private readonly OrderRoomStateCoordinator $coordinator,
    ) {
    }

    public function handle(OrderCompleted $event): void
    {
        if ($event->roomId === null) {
            return;
        }

        $this->coordinator->moveToWaitClean(
            roomId: $event->roomId,
            orderId: $event->orderId,
            context: [
                'order_no' => $event->orderNo,
                'trigger_event' => OrderCompleted::class,
            ] + $event->context,
        );
    }
}
