<?php

declare(strict_types=1);

namespace App\Modules\ShareCenter\Application\Services;

use App\Modules\ShareCenter\Domain\Entities\ShareGrant;
use App\Modules\ShareCenter\Domain\Entities\ShareLink;
use App\Modules\ShareCenter\Domain\Entities\ShareVisitor;
use DateTimeImmutable;

class ShareVisitorService
{
    /**
     * @param array<string, mixed> $payload
     */
    public function createVisitor(
        ShareLink $shareLink,
        ?ShareGrant $grant = null,
        array $payload = [],
    ): ShareVisitor {
        return new ShareVisitor(
            id: null,
            visitorNo: (string) ($payload['visitor_no'] ?? sprintf('VISITOR-%s', strtoupper(substr(md5($shareLink->shareCode . ':' . ($payload['visitor_user_id'] ?? 'guest')), 0, 10)))),
            shareCode: $shareLink->shareCode,
            visitorUserId: isset($payload['visitor_user_id']) ? (int) $payload['visitor_user_id'] : null,
            displayName: (string) ($payload['display_name'] ?? 'Guest Visitor'),
            permissionLevel: $grant?->permissionLevel ?? (string) ($payload['permission_level'] ?? 'readonly'),
            status: 'active',
            lastAccessedAt: new DateTimeImmutable(),
            meta: [
                'grant_no' => $grant?->grantNo,
                'visitor_model_is_extensible' => true,
            ],
        );
    }

    /**
     * @param list<ShareVisitor> $items
     * @return array<string, mixed>
     */
    public function listVisitors(string $shareCode, array $items = []): array
    {
        return [
            'module' => 'ShareCenter',
            'action' => 'list_share_visitors',
            'status' => 'placeholder',
            'share_code' => $shareCode,
            'items' => $items,
            'visitor_model_is_extensible' => true,
        ];
    }

    public function revokeVisitor(ShareVisitor $visitor): ShareVisitor
    {
        return new ShareVisitor(
            id: $visitor->id,
            visitorNo: $visitor->visitorNo,
            shareCode: $visitor->shareCode,
            visitorUserId: $visitor->visitorUserId,
            displayName: $visitor->displayName,
            permissionLevel: $visitor->permissionLevel,
            status: 'revoked',
            lastAccessedAt: $visitor->lastAccessedAt,
            lastControlledAt: $visitor->lastControlledAt,
            revokedAt: new DateTimeImmutable(),
            meta: $visitor->meta,
        );
    }
}
