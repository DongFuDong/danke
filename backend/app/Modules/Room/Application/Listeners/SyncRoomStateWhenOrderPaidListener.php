<?php

declare(strict_types=1);

namespace App\Modules\Room\Application\Listeners;

use App\Modules\Order\Domain\Events\OrderPaid;
use App\Modules\Room\Application\Services\OrderRoomStateCoordinator;

class SyncRoomStateWhenOrderPaidListener
{
    public function __construct(
        private readonly OrderRoomStateCoordinator $coordinator,
    ) {
    }

    public function handle(OrderPaid $event): void
    {
        if ($event->roomId === null) {
            return;
        }

        $this->coordinator->moveToWaitUse(
            roomId: $event->roomId,
            orderId: $event->orderId,
            context: [
                'order_no' => $event->orderNo,
                'trigger_event' => OrderPaid::class,
            ] + $event->context,
        );
    }
}
