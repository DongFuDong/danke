<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Infrastructure\Repositories;

use App\Modules\SceneCenter\Domain\Contracts\SceneCompensationTaskRepositoryInterface;

class InMemorySceneCompensationTaskRepository implements SceneCompensationTaskRepositoryInterface
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $tasks = [];

    public function append(array $task): array
    {
        $this->tasks[] = $task;

        return $task;
    }

    public function all(): array
    {
        return $this->tasks;
    }
}
