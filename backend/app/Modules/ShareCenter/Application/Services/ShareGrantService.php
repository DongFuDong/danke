<?php

declare(strict_types=1);

namespace App\Modules\ShareCenter\Application\Services;

use App\Modules\ShareCenter\Domain\Entities\ShareGrant;
use App\Modules\ShareCenter\Domain\Entities\ShareLink;
use DateTimeImmutable;

class ShareGrantService
{
    /**
     * @param array<string, mixed> $payload
     */
    public function createGrant(ShareLink $shareLink, array $payload = []): ShareGrant
    {
        $permissionLevel = (string) ($payload['permission_level'] ?? 'readonly');
        $controlEnabled = (bool) ($payload['control_enabled'] ?? false);

        return new ShareGrant(
            id: null,
            grantNo: (string) ($payload['grant_no'] ?? sprintf('GRANT-%s', strtoupper(substr(md5($shareLink->shareCode . ':' . ($payload['grantee_user_id'] ?? 'guest')), 0, 10)))),
            shareCode: $shareLink->shareCode,
            granteeUserId: isset($payload['grantee_user_id']) ? (int) $payload['grantee_user_id'] : null,
            permissionLevel: $permissionLevel,
            permissionCodes: $this->permissionCodes($permissionLevel, $controlEnabled),
            controlEnabled: $controlEnabled,
            status: 'active',
            grantedAt: new DateTimeImmutable(),
            expiresAt: isset($payload['expire_hours'])
                ? (new DateTimeImmutable())->modify(sprintf('+%d hours', (int) $payload['expire_hours']))
                : null,
            meta: [
                'visitor_model_is_extensible' => true,
                'resource_type' => $shareLink->resourceType,
                'resource_no' => $shareLink->resourceNo,
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function resolveAccess(
        ShareLink $shareLink,
        ?ShareGrant $grant,
        int $actorUserId,
        string $ability = 'share.read',
        ?string $controlToken = null,
    ): array {
        if ($actorUserId === $shareLink->ownerUserId) {
            return [
                'access_scope' => 'owner',
                'allowed' => true,
                'readonly' => false,
                'controllable' => true,
                'ability' => $ability,
                'header_required' => $ability === 'share.control' ? ShareLinkService::CONTROL_TOKEN_HEADER : null,
            ];
        }

        if ($grant === null || $grant->status !== 'active' || $grant->revokedAt !== null) {
            return $this->denied($ability, 'grant_missing_or_revoked');
        }

        $hasRead = in_array('share.read', $grant->permissionCodes, true)
            || in_array('share.control', $grant->permissionCodes, true);
        $hasControl = in_array('share.control', $grant->permissionCodes, true)
            && $grant->controlEnabled
            && $controlToken !== null
            && $shareLink->shareControlToken !== null
            && hash_equals($shareLink->shareControlToken, $controlToken);

        if ($ability === 'share.control') {
            return $hasControl
                ? [
                    'access_scope' => 'visitor',
                    'allowed' => true,
                    'readonly' => false,
                    'controllable' => true,
                    'ability' => $ability,
                    'header_required' => ShareLinkService::CONTROL_TOKEN_HEADER,
                ]
                : $this->denied($ability, 'control_token_invalid_or_permission_missing');
        }

        return $hasRead
            ? [
                'access_scope' => 'visitor',
                'allowed' => true,
                'readonly' => ! $grant->controlEnabled,
                'controllable' => $grant->controlEnabled,
                'ability' => $ability,
                'header_required' => $grant->controlEnabled ? ShareLinkService::CONTROL_TOKEN_HEADER : null,
            ]
            : $this->denied($ability, 'read_permission_missing');
    }

    public function revokeGrant(ShareGrant $grant): ShareGrant
    {
        return new ShareGrant(
            id: $grant->id,
            grantNo: $grant->grantNo,
            shareCode: $grant->shareCode,
            granteeUserId: $grant->granteeUserId,
            permissionLevel: $grant->permissionLevel,
            permissionCodes: $grant->permissionCodes,
            controlEnabled: $grant->controlEnabled,
            status: 'revoked',
            grantedAt: $grant->grantedAt,
            expiresAt: $grant->expiresAt,
            revokedAt: new DateTimeImmutable(),
            meta: $grant->meta,
        );
    }

    /**
     * @return list<string>
     */
    private function permissionCodes(string $permissionLevel, bool $controlEnabled): array
    {
        if ($controlEnabled || $permissionLevel === 'controllable') {
            return ['share.read', 'share.control'];
        }

        return ['share.read'];
    }

    /**
     * @return array<string, mixed>
     */
    private function denied(string $ability, string $reason): array
    {
        return [
            'access_scope' => 'visitor',
            'allowed' => false,
            'readonly' => true,
            'controllable' => false,
            'ability' => $ability,
            'deny_reason' => $reason,
            'header_required' => $ability === 'share.control' ? ShareLinkService::CONTROL_TOKEN_HEADER : null,
        ];
    }
}
