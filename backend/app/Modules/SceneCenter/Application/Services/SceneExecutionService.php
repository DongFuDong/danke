<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Services;

use App\Modules\SceneCenter\Domain\Contracts\SceneExecutionActionLogRepositoryInterface;
use App\Modules\SceneCenter\Domain\Contracts\SceneExecutionRepositoryInterface;
use App\Modules\SceneCenter\Domain\DTO\SceneTriggerContext;
use App\Modules\SceneCenter\Domain\Entities\Scene;
use App\Modules\SceneCenter\Domain\Entities\SceneAction;
use App\Modules\SceneCenter\Domain\Entities\SceneExecution;
use App\Modules\SceneCenter\Domain\Enums\SceneExecutionStatuses;

class SceneExecutionService
{
    public function __construct(
        private readonly SceneExecutionRepositoryInterface $executionRepository,
        private readonly SceneExecutionActionLogRepositoryInterface $actionLogRepository,
    ) {
    }

    /**
     * @return array{duplicate: bool, execution: SceneExecution}
     */
    public function begin(Scene $scene, int $sceneVersionId, SceneTriggerContext $context): array
    {
        if ($context->dedupeKey !== '') {
            $duplicate = $this->executionRepository->findByDedupeKey($context->dedupeKey);
            if ($duplicate !== null) {
                return ['duplicate' => true, 'execution' => $duplicate];
            }
        }

        $execution = $this->executionRepository->create(new SceneExecution(
            id: null,
            executionNo: $this->executionNo($scene->sceneCode, $context),
            sceneCode: $scene->sceneCode,
            sceneVersionId: $sceneVersionId,
            triggerEventCode: $context->triggerEventCode,
            subjectType: $context->subjectType,
            subjectId: $context->subjectId,
            storeId: $context->storeId,
            roomId: $context->roomId,
            orderId: $context->orderId,
            bookingId: $context->bookingId,
            actorType: $context->actorType,
            actorId: $context->actorId,
            status: SceneExecutionStatuses::RUNNING,
            contextJson: $context->context + [
                'request_source' => $context->requestSource,
                'request_source_no' => $context->requestSourceNo,
                'dedupe_key' => $context->dedupeKey,
            ],
        ));

        if ($context->dedupeKey !== '') {
            $this->executionRepository->rememberDedupeKey($context->dedupeKey, $execution);
        }

        return ['duplicate' => false, 'execution' => $execution];
    }

    /**
     * @param array<string, mixed> $snapshotBefore
     * @param array<string, mixed> $snapshotAfter
     * @return array<string, mixed>
     */
    public function recordAction(
        SceneExecution $execution,
        SceneAction $action,
        ?int $targetDeviceId,
        ?int $targetBindingId,
        ?string $commandNo,
        string $status,
        ?string $resultCode = null,
        ?string $resultMessage = null,
        array $snapshotBefore = [],
        array $snapshotAfter = [],
    ): array {
        return $this->actionLogRepository->append([
            'execution_id' => $execution->id,
            'scene_action_id' => $action->id,
            'scene_code' => $execution->sceneCode,
            'action_code' => $action->actionCode,
            'target_selector_code' => $action->targetSelectorCode,
            'target_device_id' => $targetDeviceId,
            'target_binding_id' => $targetBindingId,
            'command_no' => $commandNo,
            'status' => $status,
            'result_code' => $resultCode,
            'result_message' => $resultMessage,
            'snapshot_before_json' => $snapshotBefore,
            'snapshot_after_json' => $snapshotAfter,
        ]);
    }

    public function finish(SceneExecution $execution, string $status, ?string $failureSummary = null): SceneExecution
    {
        return $this->executionRepository->update(new SceneExecution(
            id: $execution->id,
            executionNo: $execution->executionNo,
            sceneCode: $execution->sceneCode,
            sceneVersionId: $execution->sceneVersionId,
            triggerEventCode: $execution->triggerEventCode,
            subjectType: $execution->subjectType,
            subjectId: $execution->subjectId,
            storeId: $execution->storeId,
            roomId: $execution->roomId,
            orderId: $execution->orderId,
            bookingId: $execution->bookingId,
            actorType: $execution->actorType,
            actorId: $execution->actorId,
            status: $status,
            contextJson: $execution->contextJson,
            failureSummary: $failureSummary,
        ));
    }

    /**
     * @return list<SceneExecution>
     */
    public function allExecutions(): array
    {
        return $this->executionRepository->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allActionLogs(): array
    {
        return $this->actionLogRepository->all();
    }

    private function executionNo(string $sceneCode, SceneTriggerContext $context): string
    {
        $subject = $context->subjectId ?? (string) ($context->roomId ?? $context->storeId ?? '0');

        return sprintf(
            '%s:%s:%s',
            strtolower($sceneCode),
            $subject,
            substr(sha1($context->triggerEventCode . '|' . $context->dedupeKey . '|' . json_encode($context->context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)), 0, 12),
        );
    }
}
