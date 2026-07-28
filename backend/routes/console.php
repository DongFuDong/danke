<?php

use App\Modules\Notification\Application\Services\BookingNotificationSchedulerService;
use App\Modules\Booking\Application\Services\BookingLockService;
use App\Modules\PaymentCenter\Application\Services\PaymentCompensationCommandService;
use App\Modules\PaymentCenter\Domain\DTO\PaymentReconcileRequestDto;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('app:health-check', function (): void {
    echo 'SuperEggshell backend console ready.'.PHP_EOL;
})->purpose('Display a basic backend readiness message');

Artisan::command(
    'payment-center:reconcile {channel} {--payment-order-no=} {--out-trade-no=} {--out-refund-no=} {--channel-trade-no=} {--channel-refund-no=} {--manual} {--scheduled}',
    function (PaymentCompensationCommandService $service): void {
        $channel = PaymentChannel::tryFrom((string) $this->argument('channel'))
            ?? throw new InvalidArgumentException('Unsupported payment callback channel.');

        $result = $service->manualReplay(new PaymentReconcileRequestDto(
            channel: $channel,
            paymentOrderNo: $this->option('payment-order-no') ?: null,
            outTradeNo: $this->option('out-trade-no') ?: null,
            outRefundNo: $this->option('out-refund-no') ?: null,
            channelTradeNo: $this->option('channel-trade-no') ?: null,
            channelRefundNo: $this->option('channel-refund-no') ?: null,
            manual: (bool) $this->option('manual'),
            scheduled: (bool) $this->option('scheduled'),
        ));

        $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
)->purpose('Queue a placeholder payment callback reconcile/compensation run');

Artisan::command(
    'booking:expire-locks {--now=} {--json}',
    function (BookingLockService $service): void {
        $result = $service->expire([
            'now' => $this->option('now') ?: 'now',
        ]);

        if ((bool) $this->option('json')) {
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return;
        }

        $this->info(sprintf(
            'Expired %d booking locks.',
            (int) ($result['expired_count'] ?? 0)
        ));

        foreach ($result['expired_lock_nos'] ?? [] as $lockNo) {
            $this->line((string) $lockNo);
        }
    }
)->purpose('Expire stale booking holds so room timelines are not blocked by dirty locks');

Artisan::command(
    'booking:dispatch-notifications {--now=} {--json}',
    function (BookingNotificationSchedulerService $service): void {
        $result = $service->dispatch([
            'now' => $this->option('now') ?: 'now',
        ]);

        if ((bool) $this->option('json')) {
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return;
        }

        $this->info(sprintf(
            'Dispatched booking notifications. start_day=%d near_start=%d',
            (int) ($result['start_day_count'] ?? 0),
            (int) ($result['near_start_count'] ?? 0),
        ));
    }
)->purpose('Dispatch official account reminders for booking day-of and 30-minute pre-start scenes');

Schedule::command('booking:dispatch-notifications')->everyMinute();
