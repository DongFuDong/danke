<?php

declare(strict_types=1);

namespace App\Modules\Order\Application\Listeners;

use App\Modules\Order\Domain\Events\OrderCompleted;
use App\Shared\Queue\Jobs\ReportDailyRecordJob;

class DispatchReportDailyRecordListener
{
    public function handle(OrderCompleted $event): void
    {
        dispatch(new ReportDailyRecordJob(
            businessDate: $event->occurredAt?->format('Y-m-d') ?? date('Y-m-d'),
            storeId: $event->storeId,
            orderId: $event->orderId,
            orderNo: $event->orderNo,
            triggerEvent: OrderCompleted::class,
            context: $event->context,
        ));
    }
}
