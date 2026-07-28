<?php

declare(strict_types=1);

namespace App\Modules\Points\Infrastructure\Providers;

use App\Modules\Points\Domain\Contracts\PointsAccountRepositoryInterface;
use App\Modules\Points\Domain\Contracts\PointsTransactionRepositoryInterface;
use App\Modules\Points\Domain\Contracts\SignInRecordRepositoryInterface;
use App\Modules\Points\Infrastructure\Repositories\EloquentPointsAccountRepository;
use App\Modules\Points\Infrastructure\Repositories\EloquentPointsTransactionRepository;
use App\Modules\Points\Infrastructure\Repositories\EloquentSignInRecordRepository;
use Illuminate\Support\ServiceProvider;

class PointsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            PointsAccountRepositoryInterface::class,
            EloquentPointsAccountRepository::class,
        );

        $this->app->bind(
            PointsTransactionRepositoryInterface::class,
            EloquentPointsTransactionRepository::class,
        );

        $this->app->bind(
            SignInRecordRepositoryInterface::class,
            EloquentSignInRecordRepository::class,
        );
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(
            database_path('migrations/points')
        );
    }
}
