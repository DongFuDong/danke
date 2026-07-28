<?php

declare(strict_types=1);

namespace App\Modules\ShareCenter\Application\Services;

use App\Modules\ShareCenter\Domain\Entities\ShareLink;
use DateTimeImmutable;

class ShareLinkService
{
    public const CONTROL_TOKEN_HEADER = 'X-Share-Control-Token';

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createLink(string $resourceType, string $resourceNo, array $payload = []): array
    {
        $shareCode = (string) ($payload['share_code'] ?? sprintf('SHARE-%s', strtoupper(substr(md5($resourceType . ':' . $resourceNo), 0, 10))));
        $shareToken = (string) ($payload['share_token'] ?? sprintf('share-token-%s', strtolower($shareCode)));
        $shareControlToken = (string) ($payload['share_control_token'] ?? sprintf('control-token-%s', strtolower($shareCode)));

        $link = new ShareLink(
            id: null,
            shareCode: $shareCode,
            shareToken: $shareToken,
            shareControlToken: $shareControlToken,
            resourceType: $resourceType,
            resourceNo: $resourceNo,
            ownerUserId: (int) ($payload['owner_user_id'] ?? 0),
            defaultPermissionLevel: (string) ($payload['default_permission_level'] ?? 'readonly'),
            status: 'active',
            expiresAt: isset($payload['expire_hours'])
                ? (new DateTimeImmutable())->modify(sprintf('+%d hours', (int) $payload['expire_hours']))
                : null,
            meta: [
                'device_control_auth_entry' => '/api/user/share-control/authorize',
                'visitor_model_is_extensible' => true,
            ],
        );

        return [
            'module' => 'ShareCenter',
            'action' => 'create_share_link',
            'status' => 'placeholder',
            'share_link' => $link,
            'device_control_header' => self::CONTROL_TOKEN_HEADER,
            'message' => 'Share link skeleton is ready and independent from order or booking detail logic.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function show(string $shareCode, array $payload = []): array
    {
        return [
            'module' => 'ShareCenter',
            'action' => 'show_share_link',
            'status' => 'placeholder',
            'share_code' => $shareCode,
            'payload' => $payload,
            'device_control_header' => self::CONTROL_TOKEN_HEADER,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function revoke(string $shareCode): array
    {
        return [
            'module' => 'ShareCenter',
            'action' => 'revoke_share_link',
            'status' => 'placeholder',
            'share_code' => $shareCode,
            'message' => 'Share link revoke skeleton is ready.',
        ];
    }
}
