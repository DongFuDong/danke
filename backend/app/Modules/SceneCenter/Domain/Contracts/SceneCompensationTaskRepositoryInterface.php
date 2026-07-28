<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\Contracts;

interface SceneCompensationTaskRepositoryInterface
{
    /**
     * @param array<string, mixed> $task
     * @return array<string, mixed>
     */
    public function append(array $task): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array;
}
