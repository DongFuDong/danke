<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Services;

use App\Modules\SceneCenter\Domain\DTO\SceneManualControlRequest;
use App\Modules\SceneCenter\Domain\DTO\SceneTriggerContext;
use App\Modules\SceneCenter\Domain\Entities\Scene;
use App\Modules\SceneCenter\Domain\Entities\SceneAction;
use App\Modules\SceneCenter\Domain\Enums\SceneCodes;
use App\Modules\SceneCenter\Domain\Enums\SceneTargetSelectors;

class SceneManualControlService
{
    public function __construct(
        private readonly ScenePolicyService $scenePolicyService,
        private readonly SceneExecutor $sceneExecutor,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(SceneManualControlRequest $request): array
    {
        $this->scenePolicyService->authorizeManualControl($request);

        $sceneCode = $request->sceneCode ?? $this->sceneCodeForRequest($request);
        $scene = new Scene(
            id: null,
            sceneCode: $sceneCode,
            sceneName: str_replace('_', ' ', $sceneCode),
            sceneType: 'MANUAL',
            scopeType: $request->storeId !== null ? 'STORE' : 'ROOM',
            subjectType: 'MANUAL_REQUEST',
            description: 'Unified manual control scene execution.',
        );
        $action = new SceneAction(
            id: null,
            sceneVersionId: 9000,
            sequenceNo: 10,
            actionCode: 'manual_control_action',
            targetSelectorCode: $request->targetSelectorCode,
            commandType: $request->commandType,
            businessPayload: $request->businessPayload,
            criticalFlag: true,
        );
        $context = new SceneTriggerContext(
            triggerEventCode: 'ManualControlRequested',
            sceneCode: $sceneCode,
            subjectType: 'MANUAL_REQUEST',
            subjectId: $sceneCode . ':' . ($request->roomId ?? $request->storeId ?? '0'),
            storeId: $request->storeId,
            roomId: $request->roomId,
            orderId: $request->orderId,
            bookingId: $request->bookingId,
            actorType: $request->actorType,
            actorId: $request->actorId,
            roleCode: $request->roleCode,
            requestSource: self::class,
            requestSourceNo: $sceneCode,
            dedupeKey: strtolower('manual:' . $sceneCode . ':' . ($request->actorId ?? 0) . ':' . $request->targetSelectorCode . ':' . $request->commandType),
            context: $request->context,
        );

        return $this->sceneExecutor->execute($scene, 9000, [$action], $context);
    }

    private function sceneCodeForRequest(SceneManualControlRequest $request): string
    {
        return match ($request->targetSelectorCode) {
            SceneTargetSelectors::STORE_MAIN_GATE => SceneCodes::MAIN_GATE_OPEN_SCENE,
            SceneTargetSelectors::ROOM_PRIMARY_DOOR => SceneCodes::ROOM_DOOR_OPEN_SCENE,
            SceneTargetSelectors::ROOM_PROJECTOR => SceneCodes::PROJECTOR_CONTROL_SCENE,
            SceneTargetSelectors::ROOM_MONITOR => SceneCodes::MONITOR_CAPTURE_SCENE,
            default => SceneCodes::MANUAL_CONTROL_SCENE,
        };
    }
}
