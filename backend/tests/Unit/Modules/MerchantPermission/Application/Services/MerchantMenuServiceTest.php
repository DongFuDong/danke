<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\MerchantPermission\Application\Services;

use App\Modules\MerchantPermission\Application\Services\MerchantMenuService;
use PHPUnit\Framework\TestCase;

class MerchantMenuServiceTest extends TestCase
{
    public function test_menu_tree_keeps_display_permission_action_permissions_and_legacy_codes_separate(): void
    {
        $menus = require __DIR__ . '/../../../../../../config/merchant_menus.php';
        $service = new MerchantMenuService($menus);
        $payload = $service->tree();

        $dashboard = $payload['menus'][0];
        $dashboardStats = $dashboard['children'][0];
        $storeConfig = $payload['menus'][2]['children'][0];

        $this->assertSame('merchant.menu.dashboard.stats', $dashboard['display_permission']);
        $this->assertSame('merchant.menu.dashboard.stats', $dashboardStats['display_permission']);
        $this->assertSame(['dashboard.stats.view'], $dashboardStats['action_permissions']);
        $this->assertSame([1], $dashboardStats['legacy_auth_codes']);
        $this->assertSame('merchant.menu.store.config', $storeConfig['display_permission']);
        $this->assertSame(['store.view', 'store.update'], $storeConfig['action_permissions']);
        $this->assertSame([21], $storeConfig['legacy_auth_codes']);
        $this->assertTrue($payload['menu_and_action_are_separate']);
    }
}
