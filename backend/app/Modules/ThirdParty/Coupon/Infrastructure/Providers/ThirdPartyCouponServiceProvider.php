<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Infrastructure\Providers;

use App\Modules\ThirdParty\Coupon\Domain\Contracts\ThirdPartyCouponGatewayInterface;
use App\Modules\ThirdParty\Coupon\Domain\Contracts\ThirdPartyCouponLogRepositoryInterface;
use App\Modules\ThirdParty\Coupon\Infrastructure\Gateways\ChannelRoutingThirdPartyCouponGateway;
use App\Modules\ThirdParty\Coupon\Infrastructure\Gateways\DouyinCouponGateway;
use App\Modules\ThirdParty\Coupon\Infrastructure\Gateways\FakeThirdPartyCouponGateway;
use App\Modules\ThirdParty\Coupon\Infrastructure\Gateways\MeituanCouponGateway;
use App\Modules\ThirdParty\Coupon\Infrastructure\Repositories\EloquentThirdPartyCouponLogRepository;
use Illuminate\Support\ServiceProvider;

class ThirdPartyCouponServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MeituanCouponGateway::class);
        $this->app->singleton(DouyinCouponGateway::class);
        $this->app->singleton(FakeThirdPartyCouponGateway::class);
        $this->app->singleton(ChannelRoutingThirdPartyCouponGateway::class, function ($app) {
            return new ChannelRoutingThirdPartyCouponGateway([
                $app->make(MeituanCouponGateway::class),
                $app->make(DouyinCouponGateway::class),
                $app->make(FakeThirdPartyCouponGateway::class),
            ]);
        });

        $this->app->bind(
            ThirdPartyCouponGatewayInterface::class,
            ChannelRoutingThirdPartyCouponGateway::class,
        );

        $this->app->bind(
            ThirdPartyCouponLogRepositoryInterface::class,
            EloquentThirdPartyCouponLogRepository::class,
        );
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(
            database_path('migrations/third_party')
        );
    }
}
