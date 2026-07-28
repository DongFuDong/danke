<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Infrastructure\Providers;

use App\Modules\PaymentCenter\Application\Services\PaymentCallbackReplayService;
use App\Modules\PaymentCenter\Application\Services\PaymentCompensationCommandService;
use App\Modules\Reconciliation\Application\Services\AlertAnalysisRuleEngine;
use App\Modules\Reconciliation\Application\Services\ChannelStatementService;
use App\Modules\Reconciliation\Application\Services\FinancialReportCenter;
use App\Modules\Reconciliation\Application\Services\FunnelSnapshotBuilder;
use App\Modules\Reconciliation\Application\Services\ReconciliationCenter;
use App\Modules\Reconciliation\Application\Services\ReconciliationRunService;
use App\Modules\Reconciliation\Application\Services\SnapshotBuilder;
use App\Modules\Reconciliation\Application\Services\SupplementaryReplayService;
use Illuminate\Support\ServiceProvider;

class ReconciliationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ChannelStatementService::class);
        $this->app->singleton(ReconciliationCenter::class);
        $this->app->singleton(ReconciliationRunService::class);
        $this->app->singleton(SnapshotBuilder::class);
        $this->app->singleton(FunnelSnapshotBuilder::class);
        $this->app->singleton(FinancialReportCenter::class);
        $this->app->singleton(AlertAnalysisRuleEngine::class);

        $this->app->singleton(SupplementaryReplayService::class, function ($app): SupplementaryReplayService {
            return new SupplementaryReplayService(
                compensationCommandService: $app->make(PaymentCompensationCommandService::class),
                paymentCallbackReplayService: $app->make(PaymentCallbackReplayService::class),
            );
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(
            database_path('migrations/reconciliation')
        );
    }
}
