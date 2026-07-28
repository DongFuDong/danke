<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Services;

use App\Modules\SceneCenter\Application\Policies\ScenePolicyCatalog;
use App\Modules\SceneCenter\Domain\DTO\SceneManualControlRequest;
use App\Modules\SceneCenter\Domain\Exceptions\ScenePolicyViolationException;

class ScenePolicyService
{
    public function __construct(
        private readonly ScenePolicyCatalog $policyCatalog,
    ) {
    }

    public function authorizeManualControl(SceneManualControlRequest $request): void
    {
        $policy = $this->policyCatalog->forRole($request->roleCode);
        if ($policy === null) {
            throw new ScenePolicyViolationException('Scene role policy not found.');
        }

        if (! in_array($request->targetSelectorCode, $policy->allowedTargetSelectors(), true)) {
            throw new ScenePolicyViolationException('Target selector is not allowed for this role.');
        }

        if (! in_array($request->commandType, $policy->allowedCommandTypes(), true)) {
            throw new ScenePolicyViolationException('Command type is not allowed for this role.');
        }

        if ($policy->requiresShareControlToken() && ! (bool) ($request->context['share_control_token_valid'] ?? false)) {
            throw new ScenePolicyViolationException('Share visitor control token is required.');
        }

        if ($policy->requiresStoreScope() && ! (bool) ($request->context['store_scope_valid'] ?? false)) {
            throw new ScenePolicyViolationException('Store scope validation failed.');
        }

        if ($policy->requiresOrderOwnership() && ! (bool) ($request->context['owns_order'] ?? false)) {
            throw new ScenePolicyViolationException('Order ownership validation failed.');
        }
    }
}
