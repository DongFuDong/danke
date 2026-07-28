<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application\Listeners;

use App\Modules\Notification\Application\Services\OrderNotificationDispatcher;
use App\Modules\Order\Domain\Events\OrderCompleted;
use Illuminate\Contracts\Queue\ShouldQueue;

final class SendMerchantOrderCompletedNotificationListener implements ShouldQueue
{
    public function __construct(
        private readonly OrderNotificationDispatcher $dispatcher,
    ) {
    }

    public function handle(OrderCompleted $event): void
    {
        $this->dispatcher->dispatchMerchantOrderCompleted($event);
    }
}
