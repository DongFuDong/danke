<?php

declare(strict_types=1);

namespace App\Modules\System\Application\Services;

use App\Modules\System\Domain\DTO\AdminAccountContext;
use App\Modules\System\Domain\DTO\AdminDataScope;
use App\Modules\System\Domain\DTO\AdminPermissionSummary;
use App\Modules\System\Domain\Enums\AdminDataScopeLevel;
use App\Shared\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

final class AdminAuthService
{
    public function __construct(
        private readonly AdminRbacCatalog $rbacCatalog,
        private readonly AdminAccountService $adminAccountService,
    ) {}

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function login(array $payload): array
    {
        $username = trim((string) ($payload['username'] ?? 'admin'));
        $password = (string) ($payload['password'] ?? '');

        $managedAccount = $this->adminAccountService->findActiveByUsername($username);
        if ($managedAccount !== null) {
            $hash = (string) ($managedAccount['password_hash'] ?? '');
            if ($hash === '' || ! password_verify($password, $hash)) {
                throw new ApiException(100001, '账号或密码错误。', Response::HTTP_UNAUTHORIZED);
            }

            $role = $this->rbacCatalog->resolveRole((string) ($managedAccount['role_code'] ?? 'platform_admin'));
            $scope = $this->rbacCatalog->defaultScopeForRole($role);

            $context = new AdminAccountContext(
                id: (int) ($managedAccount['id'] ?? 0),
                username: (string) ($managedAccount['username'] ?? $username),
                displayName: (string) ($managedAccount['display_name'] ?? $role->label()),
                role: $role,
                permissionSummary: new AdminPermissionSummary($this->rbacCatalog->permissionsForRole($role)),
                dataScope: $scope,
                token: '',
            );

            $token = $this->encodeToken($context);
            $this->adminAccountService->markLoginSuccess($context->id);

            return [
                'token' => $token,
                'account' => $context->accountArray(),
                'role' => $context->roleArray(),
                'permission_summary' => $context->permissionSummary->toArray(),
                'data_scope' => $context->dataScope->toArray(),
            ];
        }

        $role = $this->rbacCatalog->resolveRole((string) ($payload['role'] ?? $payload['role_code'] ?? $username));
        $scope = $this->scopeFromPayload($payload, $this->rbacCatalog->defaultScopeForRole($role));

        $context = new AdminAccountContext(
            id: (int) ($payload['id'] ?? 1),
            username: $username !== '' ? $username : 'admin',
            displayName: (string) ($payload['display_name'] ?? $payload['displayName'] ?? $role->label()),
            role: $role,
            permissionSummary: new AdminPermissionSummary($this->rbacCatalog->permissionsForRole($role)),
            dataScope: $scope,
            token: '',
        );

        $token = $this->encodeToken($context);

        return [
            'token' => $token,
            'account' => $context->accountArray(),
            'role' => $context->roleArray(),
            'permission_summary' => $context->permissionSummary->toArray(),
            'data_scope' => $context->dataScope->toArray(),
        ];
    }

    public function resolveToken(?string $token): AdminAccountContext
    {
        if ($token === null || trim($token) === '') {
            throw new ApiException(100001, '未登录或登录已失效', Response::HTTP_UNAUTHORIZED);
        }

        if (! str_starts_with($token, 'adminctx.')) {
            throw new ApiException(100001, '未登录或登录已失效', Response::HTTP_UNAUTHORIZED);
        }

        $encoded = substr($token, strlen('adminctx.'));
        $decoded = json_decode((string) base64_decode(strtr($encoded, '-_', '+/'), true), true);

        if (! is_array($decoded)) {
            throw new ApiException(100001, '未登录或登录已失效', Response::HTTP_UNAUTHORIZED);
        }

        $role = $this->rbacCatalog->resolveRole((string) ($decoded['role'] ?? 'platform_admin'));
        $scope = $this->scopeFromPayload((array) ($decoded['data_scope'] ?? []), $this->rbacCatalog->defaultScopeForRole($role));

        return new AdminAccountContext(
            id: (int) ($decoded['id'] ?? 1),
            username: (string) ($decoded['username'] ?? 'admin'),
            displayName: (string) ($decoded['display_name'] ?? $role->label()),
            role: $role,
            permissionSummary: new AdminPermissionSummary($this->rbacCatalog->permissionsForRole($role)),
            dataScope: $scope,
            token: $token,
        );
    }

    private function encodeToken(AdminAccountContext $context): string
    {
        $payload = [
            'id' => $context->id,
            'username' => $context->username,
            'display_name' => $context->displayName,
            'role' => $context->role->value,
            'data_scope' => $context->dataScope->toArray(),
        ];

        return 'adminctx.'.rtrim(strtr(base64_encode((string) json_encode($payload, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function scopeFromPayload(array $payload, AdminDataScope $fallback): AdminDataScope
    {
        $scopePayload = (array) ($payload['data_scope'] ?? $payload['scope'] ?? $payload);
        $level = (string) ($scopePayload['level'] ?? $scopePayload['scope_level'] ?? $scopePayload['scope_type'] ?? '');

        return match (AdminDataScopeLevel::tryFrom($level)) {
            AdminDataScopeLevel::PLATFORM => AdminDataScope::platform(),
            AdminDataScopeLevel::FRANCHISEE => AdminDataScope::franchisees((array) ($scopePayload['franchisee_ids'] ?? [])),
            AdminDataScopeLevel::STORE => AdminDataScope::stores(
                (array) ($scopePayload['store_ids'] ?? []),
                (array) ($scopePayload['franchisee_ids'] ?? [])
            ),
            null => $fallback,
        };
    }
}
