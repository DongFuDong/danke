<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Infrastructure\Providers;

use App\Modules\Settlement\Application\Services\HuifuAccountApplicationService;
use App\Modules\Settlement\Application\Services\HuifuAccountSyncService;
use App\Modules\Settlement\Application\Services\SettlementChannelReconcileService;
use App\Modules\Settlement\Application\Services\SettlementCalculator;
use App\Modules\Settlement\Application\Services\SettlementRuleService;
use App\Modules\Settlement\Application\Services\SettlementWalletReadFacade;
use App\Modules\Settlement\Application\Services\SettlementWalletService;
use App\Modules\Settlement\Application\Services\SettlementWithdrawalService;
use App\Modules\Settlement\Application\Services\WithdrawalApplicationService;
use App\Modules\Settlement\Application\Services\WithdrawalAuditService;
use App\Modules\Settlement\Application\Services\WithdrawalPayoutService;
use App\Modules\Settlement\Infrastructure\Gateways\HuifuChannelGateway;
use Illuminate\Support\ServiceProvider;

class SettlementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(HuifuChannelGateway::class);
        $this->app->singleton(SettlementCalculator::class);
        $this->app->singleton(SettlementRuleService::class);
        $this->app->singleton(SettlementWalletService::class);
        $this->app->singleton(SettlementWalletReadFacade::class);
        $this->app->singleton(SettlementWithdrawalService::class);
        $this->app->singleton(HuifuAccountApplicationService::class);
        $this->app->singleton(HuifuAccountSyncService::class);
        $this->app->singleton(WithdrawalApplicationService::class);
        $this->app->singleton(WithdrawalAuditService::class);
        $this->app->singleton(WithdrawalPayoutService::class);
        $this->app->singleton(SettlementChannelReconcileService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(
            database_path('migrations/settlement')
        );
    }
}
