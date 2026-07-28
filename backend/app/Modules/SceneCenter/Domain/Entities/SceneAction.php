<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\Entities;

final readonly class SceneAction
{
    /**
     * @param array<string, mixed> $businessPayload
     */
    public function __construct(
        public ?int $id,
        public ?int $sceneVersionId,
        public int $sequenceNo,
        public string $actionCode,
        public string $actionType = 'DEVICE_COMMAND',
        public ?string $targetSelectorCode = null,
        public ?string $commandType = null,
        public array $businessPayload = [],
        public string $successCondition = 'COMMAND_ACCEPTED',
        public int $delaySeconds = 0,
        public int $timeoutSeconds = 30,
        public bool $continueOnFailure = false,
        public bool $criticalFlag = false,
        public ?string $rollbackActionRef = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'scene_version_id' => $this->sceneVersionId,
            'sequence_no' => $this->sequenceNo,
            'action_code' => $this->actionCode,
            'action_type' => $this->actionType,
            'target_selector_code' => $this->targetSelectorCode,
            'command_type' => $this->commandType,
            'business_payload' => $this->businessPayload,
            'success_condition' => $this->successCondition,
            'delay_seconds' => $this->delaySeconds,
            'timeout_seconds' => $this->timeoutSeconds,
            'continue_on_failure' => $this->continueOnFailure,
            'critical_flag' => $this->criticalFlag,
            'rollback_action_ref' => $this->rollbackActionRef,
        ];
    }
}
