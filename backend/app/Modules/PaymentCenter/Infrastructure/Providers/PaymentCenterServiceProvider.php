<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Infrastructure\Providers;

use App\Modules\PaymentCenter\Application\Services\LegacyCallbackBridgeService;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackAppService;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackEventPublisher;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackIngress;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackLockService;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackLogService;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackReplayService;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackSyncService;
use App\Modules\PaymentCenter\Application\Services\PaymentCompensationCommandService;
use App\Modules\PaymentCenter\Application\Services\PaymentReconcileService;
use App\Modules\PaymentCenter\Infrastructure\Config\ConfigPaymentChannelConfigRepository;
use App\Modules\PaymentCenter\Repository\PaymentChannelConfigRepositoryInterface;
use App\Shared\Support\Idempotency\IdempotencyService;
use App\Shared\Support\Lock\LockService;
use Illuminate\Support\ServiceProvider;

class PaymentCenterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            PaymentChannelConfigRepositoryInterface::class,
            ConfigPaymentChannelConfigRepository::class,
        );

        $this->app->singleton(PaymentCallbackEventPublisher::class);
        $this->app->singleton(PaymentCallbackLogService::class);
        $this->app->singleton(PaymentReconcileService::class);
        $this->app->singleton(PaymentCallbackSyncService::class);
        $this->app->singleton(PaymentCallbackReplayService::class);
        $this->app->singleton(PaymentCompensationCommandService::class);

        $this->app->singleton(PaymentCallbackLockService::class, function ($app): PaymentCallbackLockService {
            return new PaymentCallbackLockService($app->make(LockService::class));
        });

        $this->app->singleton(PaymentCallbackAppService::class, function ($app): PaymentCallbackAppService {
            return new PaymentCallbackAppService(
                paymentCenterService: $app->make(\App\Modules\PaymentCenter\Application\Services\PaymentCenterService::class),
                eventPublisher: $app->make(PaymentCallbackEventPublisher::class),
                reconcileService: $app->make(PaymentReconcileService::class),
                idempotencyService: $app->make(IdempotencyService::class),
            );
        });

        $this->app->singleton(PaymentCallbackIngress::class, function ($app): PaymentCallbackIngress {
            return new PaymentCallbackIngress(
                appService: $app->make(PaymentCallbackAppService::class),
                logService: $app->make(PaymentCallbackLogService::class),
                lockService: $app->make(PaymentCallbackLockService::class),
            );
        });

        $this->app->singleton(LegacyCallbackBridgeService::class, function ($app): LegacyCallbackBridgeService {
            return new LegacyCallbackBridgeService(
                callbackIngress: $app->make(PaymentCallbackIngress::class),
            );
        });
    }
}
