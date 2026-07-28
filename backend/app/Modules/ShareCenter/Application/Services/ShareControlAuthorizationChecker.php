<?php

declare(strict_types=1);

namespace App\Modules\ShareCenter\Application\Services;

use App\Modules\ShareCenter\Domain\Entities\ShareGrant;
use App\Modules\ShareCenter\Domain\Entities\ShareLink;

class ShareControlAuthorizationChecker
{
    public function __construct(
        private readonly ?ShareGrantService $shareGrantService = null,
    ) {
    }

    /**
     * @param array<string, mixed> $headers
     * @return array<string, mixed>
     */
    public function authorize(
        ShareLink $shareLink,
        ?ShareGrant $grant,
        int $actorUserId,
        array $headers = [],
    ): array {
        $token = $this->extractControlToken($headers);

        $decision = $this->shareGrantService()->resolveAccess(
            $shareLink,
            $grant,
            $actorUserId,
            'share.control',
            $token,
        );

        return [
            'module' => 'ShareCenter',
            'action' => 'authorize_share_control',
            'status' => 'placeholder',
            'header_name' => ShareLinkService::CONTROL_TOKEN_HEADER,
            'share_code' => $shareLink->shareCode,
            'resource_type' => $shareLink->resourceType,
            'resource_no' => $shareLink->resourceNo,
            'decision' => $decision,
            'device_control_has_dedicated_authorization_entry' => true,
        ];
    }

    /**
     * @param array<string, mixed> $headers
     */
    public function extractControlToken(array $headers): ?string
    {
        foreach ($headers as $key => $value) {
            if (strcasecmp((string) $key, ShareLinkService::CONTROL_TOKEN_HEADER) === 0) {
                $token = is_string($value) ? trim($value) : '';
                return $token !== '' ? $token : null;
            }
        }

        return null;
    }

    private function shareGrantService(): ShareGrantService
    {
        return $this->shareGrantService ?? new ShareGrantService();
    }
}
