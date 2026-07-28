<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Policies;

use App\Modules\SceneCenter\Domain\Contracts\SceneRolePolicyInterface;

class ScenePolicyCatalog
{
    /**
     * @param iterable<SceneRolePolicyInterface> $policies
     */
    public function __construct(
        private readonly iterable $policies,
    ) {
    }

    public function forRole(string $roleCode): ?SceneRolePolicyInterface
    {
        foreach ($this->policies as $policy) {
            if ($policy->supports($roleCode)) {
                return $policy;
            }
        }

        return null;
    }
}
