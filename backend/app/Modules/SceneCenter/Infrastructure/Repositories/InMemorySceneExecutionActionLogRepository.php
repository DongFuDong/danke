<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Infrastructure\Repositories;

use App\Modules\SceneCenter\Domain\Contracts\SceneExecutionActionLogRepositoryInterface;

class InMemorySceneExecutionActionLogRepository implements SceneExecutionActionLogRepositoryInterface
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $logs = [];

    public function append(array $log): array
    {
        $this->logs[] = $log;

        return $log;
    }

    public function all(): array
    {
        return $this->logs;
    }
}
