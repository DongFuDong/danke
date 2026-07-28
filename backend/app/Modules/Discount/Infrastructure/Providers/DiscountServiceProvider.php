<?php

declare(strict_types=1);

namespace App\Modules\Discount\Infrastructure\Providers;

use App\Modules\Discount\Application\AssetAdapters\CardAssetAdapter;
use App\Modules\Discount\Application\AssetAdapters\CouponAssetAdapter;
use App\Modules\Discount\Application\AssetAdapters\GiftBalanceAssetAdapter;
use App\Modules\Discount\Application\AssetAdapters\PrincipalBalanceAssetAdapter;
use App\Modules\Discount\Application\AssetAdapters\ThirdPartyVoucherAssetAdapter;
use App\Modules\Discount\Application\Services\AdminDiscountRuleService;
use App\Modules\Discount\Application\Services\DiscountApplyService;
use App\Modules\Discount\Application\Services\DiscountCenter;
use App\Modules\Discount\Application\Services\DiscountEligibilityService;
use App\Modules\Discount\Application\Services\DiscountReservationService;
use App\Modules\Discount\Application\Services\DiscountRollbackService;
use App\Modules\Discount\Application\Services\RechargeRewardOrchestrator;
use Illuminate\Support\ServiceProvider;

class DiscountServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CardAssetAdapter::class);
        $this->app->singleton(CouponAssetAdapter::class);
        $this->app->singleton(GiftBalanceAssetAdapter::class);
        $this->app->singleton(PrincipalBalanceAssetAdapter::class);
        $this->app->singleton(ThirdPartyVoucherAssetAdapter::class);

        $this->app->singleton(DiscountEligibilityService::class, function ($app): DiscountEligibilityService {
            return new DiscountEligibilityService([
                $app->make(CardAssetAdapter::class),
                $app->make(CouponAssetAdapter::class),
                $app->make(GiftBalanceAssetAdapter::class),
                $app->make(PrincipalBalanceAssetAdapter::class),
                $app->make(ThirdPartyVoucherAssetAdapter::class),
            ]);
        });

        $this->app->singleton(DiscountReservationService::class, function ($app): DiscountReservationService {
            return new DiscountReservationService([
                $app->make(CardAssetAdapter::class),
                $app->make(CouponAssetAdapter::class),
                $app->make(GiftBalanceAssetAdapter::class),
                $app->make(PrincipalBalanceAssetAdapter::class),
                $app->make(ThirdPartyVoucherAssetAdapter::class),
            ]);
        });

        $this->app->singleton(DiscountApplyService::class, function ($app): DiscountApplyService {
            return new DiscountApplyService([
                $app->make(CardAssetAdapter::class),
                $app->make(CouponAssetAdapter::class),
                $app->make(GiftBalanceAssetAdapter::class),
                $app->make(PrincipalBalanceAssetAdapter::class),
                $app->make(ThirdPartyVoucherAssetAdapter::class),
            ]);
        });

        $this->app->singleton(DiscountRollbackService::class, function ($app): DiscountRollbackService {
            return new DiscountRollbackService([
                $app->make(CardAssetAdapter::class),
                $app->make(CouponAssetAdapter::class),
                $app->make(GiftBalanceAssetAdapter::class),
                $app->make(PrincipalBalanceAssetAdapter::class),
                $app->make(ThirdPartyVoucherAssetAdapter::class),
            ]);
        });

        $this->app->singleton(DiscountCenter::class);
        $this->app->singleton(RechargeRewardOrchestrator::class);
        $this->app->singleton(AdminDiscountRuleService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(
            database_path('migrations/discount')
        );
    }
}
