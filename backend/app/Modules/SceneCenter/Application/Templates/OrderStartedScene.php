<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Templates;

use App\Modules\SceneCenter\Domain\Contracts\SceneTemplateInterface;
use App\Modules\SceneCenter\Domain\Entities\Scene;
use App\Modules\SceneCenter\Domain\Entities\SceneAction;
use App\Modules\SceneCenter\Domain\Enums\SceneCodes;
use App\Modules\SceneCenter\Domain\Enums\SceneTargetSelectors;

class OrderStartedScene implements SceneTemplateInterface
{
    public function supportedSceneCodes(): array
    {
        return [SceneCodes::START_ROOM_SCENE];
    }

    public function scene(string $sceneCode): Scene
    {
        return new Scene(
            id: 1,
            sceneCode: $sceneCode,
            sceneName: 'Start Room Scene',
            sceneType: 'EVENT_DRIVEN',
            scopeType: 'ROOM',
            subjectType: 'ORDER',
            description: 'Open door, turn on lights, and start aircon when order starts.',
        );
    }

    public function versionId(string $sceneCode): int
    {
        return 1001;
    }

    public function actions(string $sceneCode): array
    {
        return [
            new SceneAction(
                id: 10011,
                sceneVersionId: $this->versionId($sceneCode),
                sequenceNo: 10,
                actionCode: 'open_room_primary_door',
                targetSelectorCode: SceneTargetSelectors::ROOM_PRIMARY_DOOR,
                commandType: 'OPEN_DOOR',
                businessPayload: ['duration' => 1, 'door_number' => 1],
                criticalFlag: true,
            ),
            new SceneAction(
                id: 10012,
                sceneVersionId: $this->versionId($sceneCode),
                sequenceNo: 20,
                actionCode: 'turn_on_room_lights',
                targetSelectorCode: SceneTargetSelectors::ROOM_LIGHT_GROUP,
                commandType: 'TURN_ON',
                businessPayload: ['duration' => 1],
            ),
            new SceneAction(
                id: 10013,
                sceneVersionId: $this->versionId($sceneCode),
                sequenceNo: 30,
                actionCode: 'preheat_aircon_after_start',
                targetSelectorCode: SceneTargetSelectors::ROOM_AIRCON,
                commandType: 'SET_TEMPERATURE',
                businessPayload: ['temp' => 24, 'mode' => 'cool', 'fan_speed' => 'auto'],
            ),
        ];
    }
}
