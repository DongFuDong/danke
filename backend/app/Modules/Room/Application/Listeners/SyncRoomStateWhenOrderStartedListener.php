<?php

declare(strict_types=1);

namespace App\Modules\Room\Application\Listeners;

use App\Modules\Order\Domain\Events\OrderStarted;
use App\Modules\Room\Application\Services\OrderRoomStateCoordinator;

class SyncRoomStateWhenOrderStartedListener
{
    public function __construct(
        private readonly OrderRoomStateCoordinator $coordinator,
    ) {
    }

    public function handle(OrderStarted $event): void
    {
        if ($event->roomId === null) {
            return;
        }

        $this->coordinator->moveToInUse(
            roomId: $event->roomId,
            orderId: $event->orderId,
            context: [
                'order_no' => $event->orderNo,
                'trigger_event' => OrderStarted::class,
            ] + $event->context,
        );
    }
}
