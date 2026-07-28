<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Order\Application\Listeners;

use App\Modules\Order\Domain\Events\OrderCompleted;
use App\Shared\Queue\Jobs\ReportDailyRecordJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DispatchReportDailyRecordListenerTest extends TestCase
{
    public function test_order_completed_event_dispatches_daily_report_job(): void
    {
        Queue::fake();

        event(new OrderCompleted(
            orderNo: 'ORD-20260602-0001',
            orderId: 1001,
            storeId: 2001,
            roomId: 3001,
            context: [
                'trigger' => 'order_finish',
            ],
        ));

        Queue::assertPushed(ReportDailyRecordJob::class, function (ReportDailyRecordJob $job): bool {
            $this->assertInstanceOf(ShouldQueue::class, $job);

            return $job->businessDate !== ''
                && $job->storeId === 2001
                && $job->orderId === 1001
                && $job->orderNo === 'ORD-20260602-0001'
                && $job->triggerEvent === OrderCompleted::class
                && $job->context['trigger'] === 'order_finish';
        });
    }
}
