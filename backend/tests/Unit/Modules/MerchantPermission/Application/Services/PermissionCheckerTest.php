<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\MerchantPermission\Application\Services;

use App\Modules\MerchantPermission\Application\Services\PermissionChecker;
use App\Shared\Exceptions\ApiException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class PermissionCheckerTest extends TestCase
{
    public function test_permission_checker_throws_unified_api_exception_when_permission_denied(): void
    {
        $checker = new PermissionChecker();

        try {
            $checker->authorizeAny(['store.view'], ['order.refund']);
            $this->fail('Expected permission checker to throw ApiException.');
        } catch (ApiException $exception) {
            $this->assertSame(PermissionChecker::ERROR_CODE_PERMISSION_DENIED, $exception->errorCode());
            $this->assertSame(Response::HTTP_FORBIDDEN, $exception->status());
            $this->assertSame(['order.refund'], $exception->errors()['required_permissions'] ?? []);
        }
    }

    public function test_decision_summary_separates_menu_permissions_from_action_permissions(): void
    {
        $checker = new PermissionChecker();

        $summary = $checker->buildDecisionSummary([
            'merchant.menu.store.config',
            'store.view',
            'store.update',
        ]);

        $this->assertSame(['merchant.menu.store.config'], $summary['menu_permissions']);
        $this->assertSame(['store.view', 'store.update'], $summary['action_permissions']);
        $this->assertTrue($summary['menu_and_action_are_separate']);
    }
}
