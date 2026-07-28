<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\MerchantPermission\Application\Services;

use App\Modules\MerchantPermission\Application\Mappers\LegacyAuthCodeMapper;
use App\Modules\MerchantPermission\Application\Services\MerchantPermissionService;
use App\Modules\MerchantPermission\Application\Services\PermissionChecker;
use App\Modules\MerchantPermission\Domain\Enums\PermissionCode;
use PHPUnit\Framework\TestCase;

class MerchantPermissionServiceTest extends TestCase
{
    public function test_legacy_auth_code_mapping_covers_required_codes_and_separates_menu_from_action_permissions(): void
    {
        $service = new MerchantPermissionService(
            new LegacyAuthCodeMapper(),
            new PermissionChecker(),
        );

        $payload = $service->legacyMap();
        $mapping = $payload['legacy_auth_codes'];

        $requiredLegacyCodes = [1, 11, 12, 20, 21, 22, 24, 25, 26, 27, 31, 32, 33, 34, 35, 36, 37, 38];

        $this->assertSame($requiredLegacyCodes, array_keys($mapping));

        foreach ($requiredLegacyCodes as $legacyCode) {
            $definition = $mapping[$legacyCode];

            $this->assertNotEmpty($definition['menu_permissions']);
            $this->assertNotEmpty($definition['action_permissions']);
            $this->assertTrue($definition['menu_and_action_are_separate']);

            foreach ($definition['menu_permissions'] as $permissionCode) {
                $this->assertStringStartsWith('merchant.menu.', $permissionCode);
            }

            foreach ($definition['action_permissions'] as $permissionCode) {
                $this->assertStringStartsWith('merchant.', 'merchant.' . $permissionCode);
                $this->assertStringStartsNotWith('merchant.menu.', $permissionCode);
            }
        }
    }

    public function test_permission_index_exposes_readable_codes_and_scope_metadata(): void
    {
        $service = new MerchantPermissionService(
            new LegacyAuthCodeMapper(),
            new PermissionChecker(),
        );

        $payload = $service->index(['store_id' => 3001]);
        $permissionCodes = array_column($payload['permission_codes'], 'code');
        $scopesByCode = [];

        foreach ($payload['permission_codes'] as $permission) {
            $scopesByCode[$permission['code']] = $permission['scope'];
        }

        $this->assertContains(PermissionCode::STORE_VIEW->value, $permissionCodes);
        $this->assertContains(PermissionCode::STORE_UPDATE->value, $permissionCodes);
        $this->assertContains(PermissionCode::ORDER_REFUND->value, $permissionCodes);
        $this->assertSame('action:view', $scopesByCode[PermissionCode::STORE_VIEW->value]);
        $this->assertSame('action:operate', $scopesByCode[PermissionCode::STORE_UPDATE->value]);
        $this->assertTrue($payload['menu_and_action_are_separate']);
    }
}
