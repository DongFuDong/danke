<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Infrastructure\Repositories;

use App\Modules\SceneCenter\Domain\Contracts\SceneExecutionRepositoryInterface;
use App\Modules\SceneCenter\Domain\Entities\SceneExecution;

class InMemorySceneExecutionRepository implements SceneExecutionRepositoryInterface
{
    /**
     * @var array<int, SceneExecution>
     */
    private array $executions = [];

    /**
     * @var array<string, int>
     */
    private array $dedupeMap = [];

    private int $nextId = 1;

    public function create(SceneExecution $execution): SceneExecution
    {
        $persisted = new SceneExecution(
            id: $execution->id ?? $this->nextId++,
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
            status: $execution->status,
            contextJson: $execution->contextJson,
            failureSummary: $execution->failureSummary,
        );

        $this->executions[$persisted->id ?? 0] = $persisted;

        return $persisted;
    }

    public function update(SceneExecution $execution): SceneExecution
    {
        $this->executions[$execution->id ?? 0] = $execution;

        return $execution;
    }

    public function findByDedupeKey(string $dedupeKey): ?SceneExecution
    {
        $id = $this->dedupeMap[$dedupeKey] ?? null;

        return $id === null ? null : ($this->executions[$id] ?? null);
    }

    public function rememberDedupeKey(string $dedupeKey, SceneExecution $execution): void
    {
        if ($execution->id !== null) {
            $this->dedupeMap[$dedupeKey] = $execution->id;
        }
    }

    public function all(): array
    {
        return array_values($this->executions);
    }
}
