<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\Contracts;

use App\Modules\SceneCenter\Domain\Entities\Scene;
use App\Modules\SceneCenter\Domain\Entities\SceneAction;

interface SceneTemplateInterface
{
    /**
     * @return list<string>
     */
    public function supportedSceneCodes(): array;

    public function scene(string $sceneCode): Scene;

    public function versionId(string $sceneCode): int;

    /**
     * @return list<SceneAction>
     */
    public function actions(string $sceneCode): array;
}
