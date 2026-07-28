<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Domain\Contracts;

interface SceneRolePolicyInterface
{
    public function supports(string $roleCode): bool;

    /**
     * @return list<string>
     */
    public function allowedTargetSelectors(): array;

    /**
     * @return list<string>
     */
    public function allowedCommandTypes(): array;

    public function requiresShareControlToken(): bool;

    public function requiresStoreScope(): bool;

    public function requiresOrderOwnership(): bool;
}
