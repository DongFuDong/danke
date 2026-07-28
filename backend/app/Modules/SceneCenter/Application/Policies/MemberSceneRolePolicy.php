<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Policies;

use App\Modules\SceneCenter\Domain\Contracts\SceneRolePolicyInterface;
use App\Modules\SceneCenter\Domain\Enums\SceneActorRoles;
use App\Modules\SceneCenter\Domain\Enums\SceneTargetSelectors;

class MemberSceneRolePolicy implements SceneRolePolicyInterface
{
    public function supports(string $roleCode): bool
    {
        return $roleCode === SceneActorRoles::MEMBER;
    }

    public function allowedTargetSelectors(): array
    {
        return [
            SceneTargetSelectors::ROOM_PRIMARY_DOOR,
            SceneTargetSelectors::ROOM_LIGHT_GROUP,
            SceneTargetSelectors::ROOM_AIRCON,
            SceneTargetSelectors::ROOM_PROJECTOR,
        ];
    }

    public function allowedCommandTypes(): array
    {
        return ['OPEN_DOOR', 'TURN_ON', 'TURN_OFF', 'SET_TEMPERATURE'];
    }

    public function requiresShareControlToken(): bool
    {
        return false;
    }

    public function requiresStoreScope(): bool
    {
        return false;
    }

    public function requiresOrderOwnership(): bool
    {
        return true;
    }
}
