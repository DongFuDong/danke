<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Services;

use App\Modules\Device\Application\Projectors\DeviceOpsLogProjector;
use App\Modules\Device\Application\Services\DeviceStateSnapshotService;
use App\Modules\Device\Domain\DTO\DeviceCommandRequest;
use App\Modules\SceneCenter\Domain\Contracts\SceneDeviceCommandBusInterface;
use App\Modules\SceneCenter\Domain\DTO\SceneTriggerContext;
use App\Modules\SceneCenter\Domain\Entities\Scene;
use App\Modules\SceneCenter\Domain\Entities\SceneAction;
use App\Modules\SceneCenter\Domain\Enums\SceneExecutionStatuses;
use App\Modules\SceneCenter\Domain\Enums\SceneTargetSelectors;

class SceneExecutor
{
    public function __construct(
        private readonly SceneExecutionService $sceneExecutionService,
        private readonly SceneDeviceSelector $sceneDeviceSelector,
        private readonly SceneDeviceCommandBusInterface $commandBus,
        private readonly SceneExecutionCompensator $compensator,
        private readonly DeviceStateSnapshotService $deviceStateSnapshotService,
        private readonly ?DeviceOpsLogProjector $deviceOpsLogProjector = null,
    ) {
    }

    /**
     * @param list<SceneAction> $actions
     * @return array<string, mixed>
     */
    public function execute(Scene $scene, int $sceneVersionId, array $actions, SceneTriggerContext $context): array
    {
        $started = $this->sceneExecutionService->begin($scene, $sceneVersionId, $context);
        $execution = $started['execution'];

        if ($started['duplicate']) {
            return [
                'status' => 'duplicate',
                'execution' => $execution->toArray(),
            ];
        }

        $overallStatus = SceneExecutionStatuses::SUCCESS;
        $failureSummary = null;

        usort($actions, static fn (SceneAction $left, SceneAction $right): int => $left->sequenceNo <=> $right->sequenceNo);

        foreach ($actions as $action) {
            $targets = $action->targetSelectorCode !== null
                ? $this->sceneDeviceSelector->select($action->targetSelectorCode, [
                    'store_id' => $context->storeId,
                    'room_id' => $context->roomId,
                ])
                : [];

            if ($targets === []) {
                $this->sceneExecutionService->recordAction(
                    $execution,
                    $action,
                    null,
                    null,
                    null,
                    'SKIPPED',
                    'target_not_found',
                    'No device matched target selector.',
                );
                continue;
            }

            foreach ($targets as $target) {
                $device = $target['device'];
                $binding = $target['binding'];
                $snapshotBefore = $this->deviceStateSnapshotService->snapshotForDevice($device->id ?? 0) ?? [];

                $request = $this->buildDeviceCommandRequest($action, $context, $device->id ?? 0);
                $result = $this->commandBus->dispatch($request);

                $status = $result->accepted ? 'SUCCEEDED' : 'FAILED';
                $log = $this->sceneExecutionService->recordAction(
                    $execution,
                    $action,
                    $device->id,
                    $binding?->id,
                    $result->commandNo,
                    $status,
                    $result->status->value,
                    $result->message,
                    $snapshotBefore,
                    $this->deviceStateSnapshotService->snapshotForDevice($device->id ?? 0) ?? [],
                );

                if (! $result->accepted) {
                    $this->compensator->compensate($execution, $action, $log);
                    $overallStatus = $action->criticalFlag || ! $action->continueOnFailure
                        ? SceneExecutionStatuses::MANUAL_REQUIRED
                        : SceneExecutionStatuses::PARTIAL_SUCCESS;
                    $failureSummary = $log['result_message'] ?? 'Scene action failed.';

                    if (! $action->continueOnFailure) {
                        break 2;
                    }
                }
            }
        }

        $execution = $this->sceneExecutionService->finish($execution, $overallStatus, $failureSummary);
        $this->deviceOpsLogProjector?->projectSceneExecution(
            $execution->toArray(),
            $this->sceneExecutionService->allActionLogs(),
        );

        return [
            'status' => strtolower($overallStatus),
            'execution' => $execution->toArray(),
            'actions' => $this->sceneExecutionService->allActionLogs(),
        ];
    }

    private function buildDeviceCommandRequest(SceneAction $action, SceneTriggerContext $context, int $deviceId): DeviceCommandRequest
    {
        $deviceCommandType = $this->translateCommandType($action);

        return new DeviceCommandRequest(
            commandType: $deviceCommandType,
            deviceId: $deviceId,
            requestSource: $context->requestSource,
            requestSourceNo: $context->requestSourceNo !== ''
                ? $context->requestSourceNo
                : $context->triggerEventCode,
            requestActorType: $context->actorType,
            requestActorId: $context->actorId,
            storeId: $context->storeId,
            roomId: $context->roomId,
            orderId: $context->orderId,
            bookingId: $context->bookingId,
            businessPayload: $this->translatePayload($action),
            idempotencyKey: sprintf(
                'scene:%s:%s:%d',
                strtolower($context->sceneCode),
                strtolower($action->actionCode),
                $deviceId,
            ),
            remark: 'Dispatched by SceneExecutor.',
        );
    }

    private function translateCommandType(SceneAction $action): string
    {
        if ($action->targetSelectorCode === SceneTargetSelectors::ROOM_AIRCON
            && in_array($action->commandType, ['TURN_ON', 'TURN_OFF', 'SET_TEMPERATURE'], true)
        ) {
            return 'AIRCON_CONTROL';
        }

        return match ($action->commandType) {
            'OPEN_DOOR' => 'OPEN_DOOR',
            'TURN_ON' => 'DEVICE_ON',
            'TURN_OFF' => 'DEVICE_OFF',
            'SET_TEMPERATURE' => 'AIRCON_CONTROL',
            'SNAPSHOT_CAPTURE' => 'MONITOR_SNAPSHOT',
            default => $action->commandType ?? 'DEVICE_ON',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function translatePayload(SceneAction $action): array
    {
        if ($action->targetSelectorCode === SceneTargetSelectors::ROOM_AIRCON) {
            return [
                'temp' => (int) ($action->businessPayload['temp'] ?? ($action->commandType === 'TURN_OFF' ? 26 : 24)),
                'mode' => (string) ($action->businessPayload['mode'] ?? ($action->commandType === 'TURN_OFF' ? 'off' : 'cool')),
                'fan_speed' => (string) ($action->businessPayload['fan_speed'] ?? 'auto'),
            ];
        }

        if ($action->commandType === 'TURN_OFF') {
            return $action->businessPayload + ['channel_no' => (int) ($action->businessPayload['channel_no'] ?? 1)];
        }

        if ($action->commandType === 'TURN_ON') {
            return $action->businessPayload + [
                'duration' => (int) ($action->businessPayload['duration'] ?? 1),
                'channel_no' => (int) ($action->businessPayload['channel_no'] ?? 1),
            ];
        }

        if ($action->commandType === 'OPEN_DOOR') {
            return $action->businessPayload + [
                'duration' => (int) ($action->businessPayload['duration'] ?? 1),
                'door_number' => (int) ($action->businessPayload['door_number'] ?? 1),
            ];
        }

        return $action->businessPayload;
    }
}
