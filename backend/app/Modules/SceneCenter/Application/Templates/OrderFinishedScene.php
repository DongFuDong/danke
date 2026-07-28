<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Templates;

use App\Modules\SceneCenter\Domain\Contracts\SceneTemplateInterface;
use App\Modules\SceneCenter\Domain\Entities\Scene;
use App\Modules\SceneCenter\Domain\Entities\SceneAction;
use App\Modules\SceneCenter\Domain\Enums\SceneCodes;
use App\Modules\SceneCenter\Domain\Enums\SceneTargetSelectors;

class OrderFinishedScene implements SceneTemplateInterface
{
    public function supportedSceneCodes(): array
    {
        return [
            SceneCodes::END_ROOM_SCENE,
            SceneCodes::MAINTAIN_RUNNING_SCENE,
            SceneCodes::TRANSFER_ROOM_SCENE,
        ];
    }

    public function scene(string $sceneCode): Scene
    {
        $subjectType = $sceneCode === SceneCodes::MAINTAIN_RUNNING_SCENE ? 'ORDER' : 'ORDER';
        $description = match ($sceneCode) {
            SceneCodes::MAINTAIN_RUNNING_SCENE => 'Keep the room running without replaying door-open actions on renew.',
            SceneCodes::TRANSFER_ROOM_SCENE => 'Transfer room orchestration placeholder.',
            default => 'Turn off room devices when order finishes.',
        };

        return new Scene(
            id: match ($sceneCode) {
                SceneCodes::END_ROOM_SCENE => 2,
                SceneCodes::MAINTAIN_RUNNING_SCENE => 6,
                default => 7,
            },
            sceneCode: $sceneCode,
            sceneName: str_replace('_', ' ', $sceneCode),
            sceneType: 'EVENT_DRIVEN',
            scopeType: 'ROOM',
            subjectType: $subjectType,
            description: $description,
        );
    }

    public function versionId(string $sceneCode): int
    {
        return match ($sceneCode) {
            SceneCodes::END_ROOM_SCENE => 1002,
            SceneCodes::MAINTAIN_RUNNING_SCENE => 1006,
            default => 1007,
        };
    }

    public function actions(string $sceneCode): array
    {
        if ($sceneCode === SceneCodes::MAINTAIN_RUNNING_SCENE) {
            return [];
        }

        if ($sceneCode === SceneCodes::TRANSFER_ROOM_SCENE) {
            return [
                new SceneAction(
                    id: 10071,
                    sceneVersionId: $this->versionId($sceneCode),
                    sequenceNo: 10,
                    actionCode: 'transfer_room_placeholder',
                    actionType: 'NOTIFY_OPERATOR',
                    continueOnFailure: true,
                ),
            ];
        }

        return [
            new SceneAction(
                id: 10021,
                sceneVersionId: $this->versionId($sceneCode),
                sequenceNo: 10,
                actionCode: 'turn_off_projector',
                targetSelectorCode: SceneTargetSelectors::ROOM_PROJECTOR,
                commandType: 'TURN_OFF',
                businessPayload: ['duration' => 1],
                continueOnFailure: true,
            ),
            new SceneAction(
                id: 10022,
                sceneVersionId: $this->versionId($sceneCode),
                sequenceNo: 20,
                actionCode: 'turn_off_aircon',
                targetSelectorCode: SceneTargetSelectors::ROOM_AIRCON,
                commandType: 'TURN_OFF',
                businessPayload: ['temp' => 26, 'mode' => 'off', 'fan_speed' => 'auto'],
            ),
            new SceneAction(
                id: 10023,
                sceneVersionId: $this->versionId($sceneCode),
                sequenceNo: 30,
                actionCode: 'turn_off_room_lights',
                targetSelectorCode: SceneTargetSelectors::ROOM_LIGHT_GROUP,
                commandType: 'TURN_OFF',
                businessPayload: ['duration' => 1],
            ),
        ];
    }
}
