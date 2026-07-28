<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Templates;

use App\Modules\SceneCenter\Domain\Contracts\SceneTemplateInterface;
use App\Modules\SceneCenter\Domain\Entities\Scene;
use App\Modules\SceneCenter\Domain\Entities\SceneAction;
use App\Modules\SceneCenter\Domain\Enums\SceneCodes;
use App\Modules\SceneCenter\Domain\Enums\SceneTargetSelectors;

class PrebookPreheatScene implements SceneTemplateInterface
{
    public function supportedSceneCodes(): array
    {
        return [
            SceneCodes::PREHEAT_AIRCON_SCENE,
            SceneCodes::CANCEL_PREHEAT_SCENE,
        ];
    }

    public function scene(string $sceneCode): Scene
    {
        return new Scene(
            id: $sceneCode === SceneCodes::PREHEAT_AIRCON_SCENE ? 3 : 8,
            sceneCode: $sceneCode,
            sceneName: str_replace('_', ' ', $sceneCode),
            sceneType: 'EVENT_DRIVEN',
            scopeType: 'ROOM',
            subjectType: 'BOOKING',
            description: $sceneCode === SceneCodes::PREHEAT_AIRCON_SCENE
                ? 'Preheat room aircon before booking starts.'
                : 'Cancel preheat placeholder for booking cancellation and expiry.',
        );
    }

    public function versionId(string $sceneCode): int
    {
        return $sceneCode === SceneCodes::PREHEAT_AIRCON_SCENE ? 1003 : 1008;
    }

    public function actions(string $sceneCode): array
    {
        if ($sceneCode === SceneCodes::CANCEL_PREHEAT_SCENE) {
            return [];
        }

        return [
            new SceneAction(
                id: 10031,
                sceneVersionId: $this->versionId($sceneCode),
                sequenceNo: 10,
                actionCode: 'preheat_room_aircon',
                targetSelectorCode: SceneTargetSelectors::ROOM_AIRCON,
                commandType: 'SET_TEMPERATURE',
                businessPayload: ['temp' => 23, 'mode' => 'cool', 'fan_speed' => 'auto'],
            ),
        ];
    }
}
