<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\Contracts;

interface SceneExecutionActionLogRepositoryInterface
{
    /**
     * @param array<string, mixed> $log
     * @return array<string, mixed>
     */
    public function append(array $log): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array;
}
