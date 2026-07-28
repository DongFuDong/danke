<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccessRbacTest extends TestCase
{
    public function test_admin_login_returns_account_role_permissions_and_data_scope(): void
    {
        $response = $this->postJson('/api/admin/auth/login', [
            'username' => 'finance',
            'role' => 'platform_finance',
        ]);

        $response->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.role.code', 'platform_finance')
            ->assertJsonPath('data.role.name', '平台财务')
            ->assertJsonPath('data.data_scope.level', 'platform')
            ->assertJsonPath('data.data_scope.level_label', '全平台')
            ->assertJsonPath('data.account.username', 'finance');

        $permissions = $response->json('data.permission_summary.permissions');
        $this->assertContains('menu.finance', $permissions);
        $this->assertContains('action.refund.review', $permissions);
    }

    public function test_me_requires_admin_token(): void
    {
        $this->getJson('/api/admin/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 100001);
    }

    public function test_legacy_demo_admin_token_is_rejected(): void
    {
        $this->withHeader('Authorization', 'Bearer admin-token-platform_admin')
            ->getJson('/api/admin/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 100001);
    }

    public function test_me_returns_current_admin_context(): void
    {
        $token = $this->loginToken('platform_operator');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admin/me')
            ->assertOk()
            ->assertJsonPath('data.role.code', 'platform_operator')
            ->assertJsonPath('data.permission_summary.menu_permissions.0', 'menu.dashboard')
            ->assertJsonPath('data.data_scope.level', 'platform');
    }

    public function test_permission_middleware_rejects_role_without_required_permission(): void
    {
        $token = $this->loginToken('platform_finance');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admin/permissions/catalog')
            ->assertForbidden()
            ->assertJsonPath('code', 140301);
    }

    public function test_permission_catalog_lists_roles_permission_layers_and_scope_levels(): void
    {
        $token = $this->loginToken('platform_admin');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admin/permissions/catalog');

        $response->assertOk()
            ->assertJsonPath('data.permission_layers.0', 'menu.*')
            ->assertJsonPath('data.data_scope_levels.2', 'store');

        $roles = array_column($response->json('data.roles'), 'code');
        $this->assertContains('platform_admin', $roles);
        $this->assertContains('platform_operator', $roles);
        $this->assertContains('platform_customer_service', $roles);
        $this->assertContains('platform_finance', $roles);
        $this->assertContains('device_operator', $roles);
        $this->assertContains('data_analyst', $roles);
    }

    public function test_data_scope_middleware_allows_store_inside_scope(): void
    {
        $token = $this->loginToken('platform_customer_service', [
            'level' => 'store',
            'store_ids' => [1, 2],
            'franchisee_ids' => [10],
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admin/permissions/probe?store_id=2')
            ->assertOk()
            ->assertJsonPath('data.allowed', true);
    }

    public function test_data_scope_middleware_rejects_franchisee_outside_scope(): void
    {
        $token = $this->loginToken('platform_operator', [
            'level' => 'franchisee',
            'franchisee_ids' => [10, 11],
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admin/permissions/probe?franchisee_id=12')
            ->assertForbidden()
            ->assertJsonPath('code', 140303)
            ->assertJsonPath('errors.scope_type', 'franchisee');
    }

    public function test_data_scope_middleware_rejects_store_outside_scope(): void
    {
        $token = $this->loginToken('platform_customer_service', [
            'level' => 'store',
            'store_ids' => [1, 2],
            'franchisee_ids' => [10],
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admin/permissions/probe?store_id=9')
            ->assertForbidden()
            ->assertJsonPath('code', 140303)
            ->assertJsonPath('errors.scope_type', 'store');
    }

    public function test_core_admin_business_routes_are_protected_by_auth_and_data_scope_middleware(): void
    {
        $routeNames = [
            'api.admin.stores.index',
            'api.admin.stores.show',
            'api.admin.orders.index',
            'api.admin.rooms.index',
            'api.admin.devices.logs.index',
            'api.admin.refunds.index',
            'api.admin.dashboard.overview',
        ];

        foreach ($routeNames as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, sprintf('Expected route [%s] to exist.', $routeName));

            $middleware = $route->gatherMiddleware();
            $this->assertContains('admin.auth', $middleware, sprintf('Expected route [%s] to require admin auth.', $routeName));
            $this->assertContains('admin.data_scope', $middleware, sprintf('Expected route [%s] to require data scope.', $routeName));
        }
    }

    public function test_all_non_public_admin_routes_are_normalized_to_admin_access_layer(): void
    {
        $publicUris = [
            'api/admin/auth/login',
            'api/admin/health',
        ];

        $authOnlyUris = [
            'api/admin/me',
            'api/admin/permissions/catalog',
        ];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if (! str_starts_with($uri, 'api/admin') || in_array($uri, $publicUris, true)) {
                continue;
            }

            $middleware = $route->gatherMiddleware();

            $this->assertContains('admin.auth', $middleware, sprintf('Expected admin route [%s] to require admin auth.', $uri));

            if (! in_array($uri, $authOnlyUris, true)) {
                $this->assertContains('admin.data_scope', $middleware, sprintf('Expected admin route [%s] to require data scope.', $uri));
            }
        }
    }

    /**
     * @param array<string, mixed> $scope
     */
    private function loginToken(string $role, array $scope = []): string
    {
        $payload = [
            'username' => $role,
            'role' => $role,
        ];

        if ($scope !== []) {
            $payload['data_scope'] = $scope;
        }

        $response = $this->postJson('/api/admin/auth/login', $payload);
        $response->assertOk();

        return (string) $response->json('data.token');
    }
}
