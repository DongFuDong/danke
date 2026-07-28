<?php

declare(strict_types=1);

namespace App\Modules\Content\Infrastructure\Providers;

use App\Modules\Content\Application\Services\ContentOperationService;
use Illuminate\Support\ServiceProvider;

class ContentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ContentOperationService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(database_path('migrations/content'));
    }
}
