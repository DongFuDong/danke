<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Infrastructure\Providers;

use App\Modules\Benefit\Domain\Contracts\BenefitOrderRepositoryInterface;
use App\Modules\Benefit\Domain\Contracts\BenefitProviderInterface;
use App\Modules\Benefit\Domain\Contracts\BenefitTemplateRepositoryInterface;
use App\Modules\Benefit\Domain\Contracts\BenefitUsageLogRepositoryInterface;
use App\Modules\Benefit\Domain\Contracts\MemberBenefitRepositoryInterface;
use App\Modules\Benefit\Infrastructure\Repositories\EloquentBenefitOrderRepository;
use App\Modules\Benefit\Infrastructure\Repositories\EloquentBenefitTemplateRepository;
use App\Modules\Benefit\Infrastructure\Repositories\EloquentBenefitUsageLogRepository;
use App\Modules\Benefit\Infrastructure\Repositories\EloquentMemberBenefitRepository;
use Illuminate\Support\ServiceProvider;

class BenefitServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            BenefitTemplateRepositoryInterface::class,
            EloquentBenefitTemplateRepository::class,
        );

        $this->app->bind(
            MemberBenefitRepositoryInterface::class,
            EloquentMemberBenefitRepository::class,
        );

        $this->app->bind(
            BenefitUsageLogRepositoryInterface::class,
            EloquentBenefitUsageLogRepository::class,
        );

        $this->app->bind(
            BenefitOrderRepositoryInterface::class,
            EloquentBenefitOrderRepository::class,
        );

        $this->app->bind(
            BenefitProviderInterface::class,
            FakeBenefitProvider::class,
        );
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(
            database_path('migrations/benefit')
        );
    }
}
