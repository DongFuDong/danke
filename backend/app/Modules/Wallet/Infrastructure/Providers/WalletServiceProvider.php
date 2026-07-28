<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Infrastructure\Providers;

use App\Modules\Wallet\Domain\Contracts\RechargeOrderRepositoryInterface;
use App\Modules\Wallet\Domain\Contracts\WalletAccountRepositoryInterface;
use App\Modules\Wallet\Domain\Contracts\WalletTransactionRepositoryInterface;
use App\Modules\Wallet\Infrastructure\Repositories\EloquentRechargeOrderRepository;
use App\Modules\Wallet\Infrastructure\Repositories\EloquentWalletAccountRepository;
use App\Modules\Wallet\Infrastructure\Repositories\EloquentWalletTransactionRepository;
use Illuminate\Support\ServiceProvider;

class WalletServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            WalletAccountRepositoryInterface::class,
            EloquentWalletAccountRepository::class,
        );

        $this->app->bind(
            WalletTransactionRepositoryInterface::class,
            EloquentWalletTransactionRepository::class,
        );

        $this->app->bind(
            RechargeOrderRepositoryInterface::class,
            EloquentRechargeOrderRepository::class,
        );
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(
            database_path('migrations/wallet')
        );
    }
}
