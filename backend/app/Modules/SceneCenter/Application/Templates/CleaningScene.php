<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Templates;

use App\Modules\SceneCenter\Domain\Contracts\SceneTemplateInterface;
use App\Modules\SceneCenter\Domain\Entities\Scene;
use App\Modules\SceneCenter\Domain\Entities\SceneAction;
use App\Modules\SceneCenter\Domain\Enums\SceneCodes;
use App\Modules\SceneCenter\Domain\Enums\SceneTargetSelectors;

class CleaningScene implements SceneTemplateInterface
{
    public function supportedSceneCodes(): array
    {
        return [
            SceneCodes::CLEANING_ENTRY_SCENE,
            SceneCodes::CLEANING_EXIT_SCENE,
        ];
    }

    public function scene(string $sceneCode): Scene
    {
        return new Scene(
            id: $sceneCode === SceneCodes::CLEANING_ENTRY_SCENE ? 4 : 5,
            sceneCode: $sceneCode,
            sceneName: str_replace('_', ' ', $sceneCode),
            sceneType: 'EVENT_DRIVEN',
            scopeType: 'ROOM',
            subjectType: 'ROOM',
            description: $sceneCode === SceneCodes::CLEANING_ENTRY_SCENE
                ? 'Enable cleaning-friendly lights and short-open door.'
                : 'Exit cleaning mode and turn off cleaning-only devices.',
        );
    }

    public function versionId(string $sceneCode): int
    {
        return $sceneCode === SceneCodes::CLEANING_ENTRY_SCENE ? 1004 : 1005;
    }

    public function actions(string $sceneCode): array
    {
        if ($sceneCode === SceneCodes::CLEANING_EXIT_SCENE) {
            return [
                new SceneAction(
                    id: 10051,
                    sceneVersionId: $this->versionId($sceneCode),
                    sequenceNo: 10,
                    actionCode: 'turn_off_cleaning_lights',
                    targetSelectorCode: SceneTargetSelectors::ROOM_LIGHT_GROUP,
                    commandType: 'TURN_OFF',
                    businessPayload: ['duration' => 1],
                ),
            ];
        }

        return [
            new SceneAction(
                id: 10041,
                sceneVersionId: $this->versionId($sceneCode),
                sequenceNo: 10,
                actionCode: 'open_room_for_cleaning',
                targetSelectorCode: SceneTargetSelectors::ROOM_PRIMARY_DOOR,
                commandType: 'OPEN_DOOR',
                businessPayload: ['duration' => 1, 'door_number' => 1],
                criticalFlag: true,
            ),
            new SceneAction(
                id: 10042,
                sceneVersionId: $this->versionId($sceneCode),
                sequenceNo: 20,
                actionCode: 'turn_on_cleaning_lights',
                targetSelectorCode: SceneTargetSelectors::ROOM_LIGHT_GROUP,
                commandType: 'TURN_ON',
                businessPayload: ['duration' => 1],
            ),
        ];
    }
}
