<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\Contracts;

use App\Modules\SceneCenter\Domain\Entities\SceneExecution;

interface SceneExecutionRepositoryInterface
{
    public function create(SceneExecution $execution): SceneExecution;

    public function update(SceneExecution $execution): SceneExecution;

    public function findByDedupeKey(string $dedupeKey): ?SceneExecution;

    public function rememberDedupeKey(string $dedupeKey, SceneExecution $execution): void;

    /**
     * @return list<SceneExecution>
     */
    public function all(): array;
}
