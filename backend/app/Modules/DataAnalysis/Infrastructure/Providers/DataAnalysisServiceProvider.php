<?php

declare(strict_types=1);

namespace App\Modules\DataAnalysis\Infrastructure\Providers;

use App\Modules\DataAnalysis\Application\Services\AdminDashboardService;
use App\Modules\DataAnalysis\Application\Services\BusinessAlertEvaluationService;
use App\Modules\DataAnalysis\Application\Services\BusinessAlertManagementService;
use App\Modules\DataAnalysis\Application\Services\BusinessAlertQueryService;
use App\Modules\DataAnalysis\Application\Services\DailyRankingQueryService;
use App\Modules\DataAnalysis\Application\Services\DailyReportGenerationService;
use App\Modules\DataAnalysis\Application\Services\DailyTrendQueryService;
use App\Modules\DataAnalysis\Application\Services\StoreHealthScoringService;
use Illuminate\Support\ServiceProvider;

class DataAnalysisServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DailyReportGenerationService::class);
        $this->app->singleton(DailyTrendQueryService::class);
        $this->app->singleton(DailyRankingQueryService::class);
        $this->app->singleton(StoreHealthScoringService::class);
        $this->app->singleton(BusinessAlertEvaluationService::class);
        $this->app->singleton(BusinessAlertQueryService::class);
        $this->app->singleton(BusinessAlertManagementService::class);
        $this->app->singleton(AdminDashboardService::class);
    }
}
