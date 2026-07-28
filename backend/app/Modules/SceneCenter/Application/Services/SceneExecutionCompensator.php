<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Services;

use App\Modules\SceneCenter\Domain\Contracts\SceneCompensationTaskRepositoryInterface;
use App\Modules\SceneCenter\Domain\Entities\SceneAction;
use App\Modules\SceneCenter\Domain\Entities\SceneExecution;
use App\Modules\SceneCenter\Domain\Enums\SceneCompensationTaskTypes;

class SceneExecutionCompensator
{
    public function __construct(
        private readonly SceneCompensationTaskRepositoryInterface $repository,
    ) {
    }

    /**
     * @param array<string, mixed> $actionLog
     * @return list<array<string, mixed>>
     */
    public function compensate(SceneExecution $execution, SceneAction $action, array $actionLog): array
    {
        $tasks = [
            [
                'execution_id' => $execution->id,
                'task_type' => SceneCompensationTaskTypes::REPLAY_FAILED_ACTION,
                'status' => 'PENDING',
                'reason_code' => 'scene_action_failed',
                'resolution_note' => 'Replay failed action from scene compensation entry.',
                'action_code' => $action->actionCode,
                'command_no' => $actionLog['command_no'] ?? null,
            ],
            [
                'execution_id' => $execution->id,
                'task_type' => SceneCompensationTaskTypes::NOTIFY_MERCHANT,
                'status' => 'PENDING',
                'reason_code' => 'notify_merchant',
                'resolution_note' => 'Notify merchant that scene execution needs attention.',
                'action_code' => $action->actionCode,
            ],
            [
                'execution_id' => $execution->id,
                'task_type' => SceneCompensationTaskTypes::CREATE_MANUAL_TASK,
                'status' => 'PENDING',
                'reason_code' => 'manual_scene_followup',
                'resolution_note' => 'Create manual room follow-up task for failed scene action.',
                'action_code' => $action->actionCode,
            ],
        ];

        foreach ($tasks as $task) {
            $this->repository->append($task);
        }

        return $tasks;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allTasks(): array
    {
        return $this->repository->all();
    }
}
