<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\ShareCenter\Application\Services;

use App\Modules\ShareCenter\Application\Services\ShareControlAuthorizationChecker;
use App\Modules\ShareCenter\Application\Services\ShareGrantService;
use App\Modules\ShareCenter\Application\Services\ShareLinkService;
use PHPUnit\Framework\TestCase;

class ShareGrantServiceTest extends TestCase
{
    public function test_owner_access_is_always_allowed(): void
    {
        $linkService = new ShareLinkService();
        $grantService = new ShareGrantService();

        $linkPayload = $linkService->createLink('order', 'ORDER-5001', [
            'owner_user_id' => 1001,
        ]);

        $decision = $grantService->resolveAccess(
            $linkPayload['share_link'],
            null,
            1001,
            'share.read',
        );

        $this->assertTrue($decision['allowed']);
        $this->assertSame('owner', $decision['access_scope']);
        $this->assertTrue($decision['controllable']);
    }

    public function test_visitor_readonly_access_is_allowed_but_not_controllable(): void
    {
        $linkService = new ShareLinkService();
        $grantService = new ShareGrantService();

        $link = $linkService->createLink('order', 'ORDER-5002', [
            'owner_user_id' => 1002,
        ])['share_link'];
        $grant = $grantService->createGrant($link, [
            'grantee_user_id' => 2002,
            'permission_level' => 'readonly',
            'control_enabled' => false,
        ]);

        $decision = $grantService->resolveAccess($link, $grant, 2002, 'share.read');

        $this->assertTrue($decision['allowed']);
        $this->assertTrue($decision['readonly']);
        $this->assertFalse($decision['controllable']);
    }

    public function test_visitor_control_access_requires_share_control_token(): void
    {
        $linkService = new ShareLinkService();
        $grantService = new ShareGrantService();
        $checker = new ShareControlAuthorizationChecker($grantService);

        $link = $linkService->createLink('order', 'ORDER-5003', [
            'owner_user_id' => 1003,
            'share_control_token' => 'control-5003',
        ])['share_link'];
        $grant = $grantService->createGrant($link, [
            'grantee_user_id' => 2003,
            'permission_level' => 'controllable',
            'control_enabled' => true,
        ]);

        $result = $checker->authorize($link, $grant, 2003, [
            'X-Share-Control-Token' => 'control-5003',
        ]);

        $this->assertTrue($result['decision']['allowed']);
        $this->assertTrue($result['decision']['controllable']);
        $this->assertSame('X-Share-Control-Token', $result['header_name']);
    }

    public function test_revoked_visitor_access_is_denied(): void
    {
        $linkService = new ShareLinkService();
        $grantService = new ShareGrantService();

        $link = $linkService->createLink('order', 'ORDER-5004', [
            'owner_user_id' => 1004,
        ])['share_link'];
        $grant = $grantService->createGrant($link, [
            'grantee_user_id' => 2004,
            'permission_level' => 'readonly',
        ]);
        $revoked = $grantService->revokeGrant($grant);

        $decision = $grantService->resolveAccess($link, $revoked, 2004, 'share.read');

        $this->assertFalse($decision['allowed']);
        $this->assertSame('grant_missing_or_revoked', $decision['deny_reason']);
    }
}
