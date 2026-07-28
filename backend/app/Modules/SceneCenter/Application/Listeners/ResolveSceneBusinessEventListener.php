<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Listeners;

use App\Modules\SceneCenter\Application\Services\SceneExecutor;
use App\Modules\SceneCenter\Application\Services\SceneTriggerResolver;

class ResolveSceneBusinessEventListener
{
    public function __construct(
        private readonly SceneTriggerResolver $sceneTriggerResolver,
        private readonly SceneExecutor $sceneExecutor,
    ) {
    }

    public function handle(object $event): void
    {
        if (! (bool) config('scene_center.enable_event_subscriptions', false)) {
            return;
        }

        $resolved = $this->sceneTriggerResolver->resolve($event);
        if ($resolved === null) {
            return;
        }

        $this->sceneExecutor->execute(
            $resolved['scene'],
            $resolved['version_id'],
            $resolved['actions'],
            $resolved['context'],
        );
    }
}
