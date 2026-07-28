<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Contracts;

interface RefundSceneStrategyInterface
{
    public function sceneCode(): string;

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function describe(array $context = []): array;
}
