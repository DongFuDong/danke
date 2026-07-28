<?php

namespace App\Providers;

use App\Shared\Infrastructure\Idempotency\EloquentIdempotencyRecordRepository;
use App\Shared\Infrastructure\Lock\ArrayLockStore;
use App\Shared\Infrastructure\Lock\RedisLockStore;
use App\Shared\Support\Idempotency\Contracts\IdempotencyRecordRepositoryInterface;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            IdempotencyRecordRepositoryInterface::class,
            EloquentIdempotencyRecordRepository::class,
        );

        $lockStore = strtolower((string) env('LOCK_STORE', 'redis'));

        $this->app->bind(
            LockStoreInterface::class,
            match ($lockStore) {
                'array', 'memory', 'in-memory' => ArrayLockStore::class,
                default => RedisLockStore::class,
            },
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        $this->loadMigrationsFrom([
            database_path('migrations/user'),
            database_path('migrations/franchisee'),
            database_path('migrations/store'),
            database_path('migrations/room'),
            database_path('migrations/order'),
            database_path('migrations/refund'),
            database_path('migrations/payment'),
            database_path('migrations/reservation'),
            database_path('migrations/booking'),
            database_path('migrations/member'),
            database_path('migrations/merchant_account'),
            database_path('migrations/merchant_permission'),
            database_path('migrations/merchant_scope'),
        ]);
    }
}
