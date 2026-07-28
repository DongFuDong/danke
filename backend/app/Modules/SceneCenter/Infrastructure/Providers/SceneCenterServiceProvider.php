<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Infrastructure\Providers;

use App\Modules\SceneCenter\Application\Policies\MemberSceneRolePolicy;
use App\Modules\SceneCenter\Application\Policies\ScenePolicyCatalog;
use App\Modules\SceneCenter\Application\Policies\ShareVisitorSceneRolePolicy;
use App\Modules\SceneCenter\Application\Policies\StaffSceneRolePolicy;
use App\Modules\SceneCenter\Application\Policies\StoreManagerSceneRolePolicy;
use App\Modules\SceneCenter\Application\Services\DeviceCommandSceneGateway;
use App\Modules\SceneCenter\Application\Services\SceneDeviceSelector;
use App\Modules\SceneCenter\Application\Services\SceneExecutionCompensator;
use App\Modules\SceneCenter\Application\Services\SceneExecutionService;
use App\Modules\SceneCenter\Application\Services\SceneExecutor;
use App\Modules\SceneCenter\Application\Services\SceneManualControlService;
use App\Modules\SceneCenter\Application\Services\ScenePolicyService;
use App\Modules\SceneCenter\Application\Services\SceneTriggerResolver;
use App\Modules\SceneCenter\Application\Templates\CleaningScene;
use App\Modules\SceneCenter\Application\Templates\OrderFinishedScene;
use App\Modules\SceneCenter\Application\Templates\OrderStartedScene;
use App\Modules\SceneCenter\Application\Templates\PrebookPreheatScene;
use App\Modules\SceneCenter\Domain\Contracts\SceneCompensationTaskRepositoryInterface;
use App\Modules\SceneCenter\Domain\Contracts\SceneDeviceCommandBusInterface;
use App\Modules\SceneCenter\Domain\Contracts\SceneExecutionActionLogRepositoryInterface;
use App\Modules\SceneCenter\Domain\Contracts\SceneExecutionRepositoryInterface;
use App\Modules\SceneCenter\Infrastructure\Repositories\InMemorySceneCompensationTaskRepository;
use App\Modules\SceneCenter\Infrastructure\Repositories\InMemorySceneExecutionActionLogRepository;
use App\Modules\SceneCenter\Infrastructure\Repositories\InMemorySceneExecutionRepository;
use Illuminate\Support\ServiceProvider;

class SceneCenterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(InMemorySceneExecutionRepository::class);
        $this->app->singleton(InMemorySceneExecutionActionLogRepository::class);
        $this->app->singleton(InMemorySceneCompensationTaskRepository::class);

        $this->app->singleton(SceneExecutionRepositoryInterface::class, InMemorySceneExecutionRepository::class);
        $this->app->singleton(SceneExecutionActionLogRepositoryInterface::class, InMemorySceneExecutionActionLogRepository::class);
        $this->app->singleton(SceneCompensationTaskRepositoryInterface::class, InMemorySceneCompensationTaskRepository::class);

        $this->app->singleton(OrderStartedScene::class);
        $this->app->singleton(OrderFinishedScene::class);
        $this->app->singleton(PrebookPreheatScene::class);
        $this->app->singleton(CleaningScene::class);

        $this->app->singleton(MemberSceneRolePolicy::class);
        $this->app->singleton(ShareVisitorSceneRolePolicy::class);
        $this->app->singleton(StaffSceneRolePolicy::class);
        $this->app->singleton(StoreManagerSceneRolePolicy::class);

        $this->app->singleton(ScenePolicyCatalog::class, function ($app) {
            return new ScenePolicyCatalog([
                $app->make(MemberSceneRolePolicy::class),
                $app->make(ShareVisitorSceneRolePolicy::class),
                $app->make(StaffSceneRolePolicy::class),
                $app->make(StoreManagerSceneRolePolicy::class),
            ]);
        });

        $this->app->bind(SceneDeviceCommandBusInterface::class, DeviceCommandSceneGateway::class);
        $this->app->singleton(SceneTriggerResolver::class, function ($app) {
            return new SceneTriggerResolver([
                $app->make(OrderStartedScene::class),
                $app->make(OrderFinishedScene::class),
                $app->make(PrebookPreheatScene::class),
                $app->make(CleaningScene::class),
            ]);
        });
        $this->app->singleton(SceneExecutionService::class);
        $this->app->singleton(ScenePolicyService::class);
        $this->app->singleton(SceneDeviceSelector::class);
        $this->app->singleton(SceneExecutionCompensator::class);
        $this->app->singleton(SceneExecutor::class);
        $this->app->singleton(SceneManualControlService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(database_path('migrations/scene_center'));
    }
}
