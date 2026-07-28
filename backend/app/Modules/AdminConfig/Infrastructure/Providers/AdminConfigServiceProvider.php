<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Infrastructure\Providers;

use App\Modules\AdminConfig\Application\Adapters\LegacyAdminConfigAdapter;
use App\Modules\AdminConfig\Application\Services\AdminConfigCenter;
use App\Modules\AdminConfig\Application\Services\ConfigPreviewService;
use App\Modules\AdminConfig\Application\Services\DiscountConfigCenter;
use App\Modules\AdminConfig\Application\Services\MerchantConfigScopeGuard;
use App\Modules\AdminConfig\Application\Services\PriceConfigCenter;
use App\Modules\AdminConfig\Application\Services\SettlementConfigCenter;
use App\Modules\AdminConfig\Application\Validators\DiscountConfigValidator;
use App\Modules\AdminConfig\Application\Validators\PriceConfigValidator;
use App\Modules\AdminConfig\Application\Validators\ScopeConflictValidator;
use App\Modules\AdminConfig\Application\Validators\SettlementConfigValidator;
use Illuminate\Support\ServiceProvider;

class AdminConfigServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AdminConfigCenter::class);
        $this->app->singleton(ScopeConflictValidator::class);
        $this->app->singleton(PriceConfigValidator::class);
        $this->app->singleton(DiscountConfigValidator::class);
        $this->app->singleton(SettlementConfigValidator::class);
        $this->app->singleton(MerchantConfigScopeGuard::class);
        $this->app->singleton(PriceConfigCenter::class);
        $this->app->singleton(DiscountConfigCenter::class);
        $this->app->singleton(SettlementConfigCenter::class);
        $this->app->singleton(LegacyAdminConfigAdapter::class);
        $this->app->singleton(ConfigPreviewService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(
            database_path('migrations/config')
        );
    }
}
