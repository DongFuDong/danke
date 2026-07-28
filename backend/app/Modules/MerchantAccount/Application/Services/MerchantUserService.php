<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class MerchantUserService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function index(array $filters = []): array
    {
        if (! $this->hasCoreTables()) {
            return $this->emptyPaginatedResult($filters);
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(1, min(100, (int) ($filters['page_size'] ?? 20)));

        $query = DB::table('merchant_users')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'merchant_users.default_franchisee_id')
            ->leftJoin('stores', 'stores.id', '=', 'merchant_users.default_store_id')
            ->whereNull('merchant_users.deleted_at')
            ->select([
                'merchant_users.id',
                'merchant_users.legacy_staff_id',
                'merchant_users.display_name',
                'merchant_users.status',
                'merchant_users.default_franchisee_id',
                'franchisees.name as default_franchisee_name',
                'merchant_users.default_store_id',
                'stores.name as default_store_name',
                'merchant_users.account_type_hint',
                'merchant_users.mobile',
                'merchant_users.last_login_at',
                'merchant_users.password_upgraded_at',
                'merchant_users.created_at',
                'merchant_users.updated_at',
            ]);

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where(function ($nested) use ($keyword): void {
                $nested
                    ->where('merchant_users.display_name', 'like', '%' . $keyword . '%')
                    ->orWhere('merchant_users.mobile', 'like', '%' . $keyword . '%');
            });
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $query->where('merchant_users.status', $status);
        }

        if (isset($filters['franchisee_id']) && is_numeric($filters['franchisee_id'])) {
            $query->where('merchant_users.default_franchisee_id', (int) $filters['franchisee_id']);
        }

        if (isset($filters['store_id']) && is_numeric($filters['store_id'])) {
            $query->where('merchant_users.default_store_id', (int) $filters['store_id']);
        }

        $total = (clone $query)->count();
        $rows = $query
            ->orderByDesc('merchant_users.updated_at')
            ->orderByDesc('merchant_users.id')
            ->forPage($page, $pageSize)
            ->get()
            ->map(fn ($row): array => $this->mapUserRow((array) $row))
            ->all();

        $userIds = array_map(static fn (array $item): int => (int) $item['id'], $rows);
        $rolesByUser = $this->rolesByUser($userIds);
        $scopesByUser = $this->storeScopesByUser($userIds);
        $identitiesByUser = $this->identitiesByUser($userIds);

        return [
            'items' => array_map(function (array $item) use ($rolesByUser, $scopesByUser, $identitiesByUser): array {
                $id = (int) $item['id'];

                return $item + [
                    'status_text' => $this->userStatusText((string) $item['status']),
                    'identities' => $identitiesByUser[$id] ?? [],
                    'roles' => $rolesByUser[$id] ?? [],
                    'store_scopes' => $scopesByUser[$id] ?? [],
                    'role_summary' => $this->roleSummary($rolesByUser[$id] ?? []),
                    'store_scope_summary' => $this->scopeSummary($scopesByUser[$id] ?? []),
                ];
            }, $rows),
            'meta' => [
                'current_page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => (int) ceil($total / $pageSize),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function show(int $merchantUserId): array
    {
        $user = $this->findUserRow($merchantUserId);
        if ($user === null) {
            throw new InvalidArgumentException('商户账号不存在。');
        }

        $roles = $this->rolesByUser([$merchantUserId])[$merchantUserId] ?? [];
        $scopes = $this->storeScopesByUser([$merchantUserId])[$merchantUserId] ?? [];
        $identities = $this->identitiesByUser([$merchantUserId])[$merchantUserId] ?? [];

        return $user + [
            'status_text' => $this->userStatusText((string) $user['status']),
            'identities' => $identities,
            'roles' => $roles,
            'store_scopes' => $scopes,
            'role_summary' => $this->roleSummary($roles),
            'store_scope_summary' => $this->scopeSummary($scopes),
            'login_logs' => $this->loginLogs($merchantUserId),
            'permission_logs' => $this->permissionLogs($merchantUserId),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function store(array $payload): array
    {
        if (! $this->hasCoreTables()) {
            throw new InvalidArgumentException('商户账号基础表未初始化。');
        }

        $displayName = $this->requiredString($payload['display_name'] ?? null, '账号名称不能为空。');
        $account = $this->requiredString($payload['account'] ?? null, '登录账号不能为空。');
        $password = $this->requiredString($payload['password'] ?? null, '登录密码不能为空。');
        $mobile = $this->nullableString($payload['mobile'] ?? null);
        $status = $this->normalizeUserStatus($payload['status'] ?? 'active');
        $defaultFranchiseeId = $this->nullableInt($payload['default_franchisee_id'] ?? null);
        $defaultStoreId = $this->nullableInt($payload['default_store_id'] ?? null);
        $accountTypeHint = $this->nullableString($payload['account_type_hint'] ?? null);
        $roleIds = $this->normalizeIds($payload['role_ids'] ?? []);
        $storeScopeStoreIds = $this->normalizeIds($payload['store_scope_store_ids'] ?? []);
        $operatorUserId = $this->nullableInt($payload['operator_user_id'] ?? null);

        if (mb_strlen($password) < 6) {
            throw new InvalidArgumentException('登录密码至少需要 6 位。');
        }

        $this->assertIdentityUnique('account', $account);
        if ($mobile !== null) {
            $this->assertIdentityUnique('mobile', $mobile);
        }

        return DB::transaction(function () use (
            $displayName,
            $account,
            $password,
            $mobile,
            $status,
            $defaultFranchiseeId,
            $defaultStoreId,
            $accountTypeHint,
            $roleIds,
            $storeScopeStoreIds,
            $operatorUserId
        ): array {
            $merchantUserId = (int) DB::table('merchant_users')->insertGetId([
                'legacy_staff_id' => null,
                'display_name' => $displayName,
                'status' => $status,
                'default_franchisee_id' => $defaultFranchiseeId,
                'default_store_id' => $defaultStoreId,
                'account_type_hint' => $accountTypeHint,
                'mobile' => $mobile,
                'last_login_at' => null,
                'password_upgraded_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
                'deleted_at' => null,
            ]);

            $this->insertIdentity(
                merchantUserId: $merchantUserId,
                identityType: 'account',
                identifier: $account,
                credentialHash: password_hash($password, PASSWORD_BCRYPT),
                isPrimary: true,
                legacyAccountType: $accountTypeHint,
            );

            if ($mobile !== null) {
                $this->insertIdentity(
                    merchantUserId: $merchantUserId,
                    identityType: 'mobile',
                    identifier: $mobile,
                    credentialHash: null,
                    isPrimary: false,
                    legacyAccountType: $accountTypeHint,
                );
            }

            if ($roleIds !== []) {
                $this->replaceRoles($merchantUserId, $roleIds, $defaultFranchiseeId, $defaultStoreId, null);
            }

            $scopeStores = $storeScopeStoreIds !== [] ? $storeScopeStoreIds : ($defaultStoreId !== null ? [$defaultStoreId] : []);
            if ($scopeStores !== [] || $defaultFranchiseeId !== null || $defaultStoreId !== null) {
                $this->replaceStoreScopes(
                    merchantUserId: $merchantUserId,
                    scopeMode: count($scopeStores) > 1 ? 'multi_store' : ($defaultStoreId !== null ? 'single_store' : 'all_franchisee_stores'),
                    franchiseeId: $defaultFranchiseeId,
                    storeId: $defaultStoreId,
                    storeIds: $scopeStores,
                    operatorUserId: $operatorUserId,
                    membershipIdentifier: null,
                );
            }

            $this->writePermissionLog($merchantUserId, $operatorUserId, null, null, 'account_create', [
                'display_name' => $displayName,
                'account' => $account,
                'default_franchisee_id' => $defaultFranchiseeId,
                'default_store_id' => $defaultStoreId,
            ]);

            return $this->show($merchantUserId);
        });
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function update(int $merchantUserId, array $payload): array
    {
        $current = $this->findUserRow($merchantUserId);
        if ($current === null) {
            throw new InvalidArgumentException('商户账号不存在。');
        }

        $displayName = $this->requiredString($payload['display_name'] ?? null, '账号名称不能为空。');
        $account = $this->nullableString($payload['account'] ?? null);
        $mobile = $this->nullableString($payload['mobile'] ?? null);
        $status = $this->normalizeUserStatus($payload['status'] ?? ($current['status'] ?? 'active'));
        $defaultFranchiseeId = $this->nullableInt($payload['default_franchisee_id'] ?? null);
        $defaultStoreId = $this->nullableInt($payload['default_store_id'] ?? null);
        $accountTypeHint = $this->nullableString($payload['account_type_hint'] ?? null);
        $roleIds = array_key_exists('role_ids', $payload) ? $this->normalizeIds($payload['role_ids']) : null;
        $storeScopeStoreIds = array_key_exists('store_scope_store_ids', $payload) ? $this->normalizeIds($payload['store_scope_store_ids']) : null;
        $operatorUserId = $this->nullableInt($payload['operator_user_id'] ?? null);

        if ($mobile !== null) {
            $this->assertIdentityUnique('mobile', $mobile, $merchantUserId);
        }
        if ($account !== null) {
            $this->assertIdentityUnique('account', $account, $merchantUserId);
        }

        return DB::transaction(function () use (
            $merchantUserId,
            $displayName,
            $account,
            $mobile,
            $status,
            $defaultFranchiseeId,
            $defaultStoreId,
            $accountTypeHint,
            $roleIds,
            $storeScopeStoreIds,
            $operatorUserId
        ): array {
            DB::table('merchant_users')
                ->where('id', $merchantUserId)
                ->whereNull('deleted_at')
                ->update([
                    'display_name' => $displayName,
                    'status' => $status,
                    'default_franchisee_id' => $defaultFranchiseeId,
                    'default_store_id' => $defaultStoreId,
                    'account_type_hint' => $accountTypeHint,
                    'mobile' => $mobile,
                    'updated_at' => now(),
                ]);

            $this->syncAccountIdentity($merchantUserId, $account, $accountTypeHint);
            $this->syncMobileIdentity($merchantUserId, $mobile, $accountTypeHint);

            if ($roleIds !== null) {
                $this->replaceRoles($merchantUserId, $roleIds, $defaultFranchiseeId, $defaultStoreId, null);
            }

            if ($storeScopeStoreIds !== null) {
                $scopeStores = $storeScopeStoreIds !== [] ? $storeScopeStoreIds : ($defaultStoreId !== null ? [$defaultStoreId] : []);
                $this->replaceStoreScopes(
                    merchantUserId: $merchantUserId,
                    scopeMode: count($scopeStores) > 1 ? 'multi_store' : ($defaultStoreId !== null ? 'single_store' : 'all_franchisee_stores'),
                    franchiseeId: $defaultFranchiseeId,
                    storeId: $defaultStoreId,
                    storeIds: $scopeStores,
                    operatorUserId: $operatorUserId,
                    membershipIdentifier: null,
                );
            }

            $this->writePermissionLog($merchantUserId, $operatorUserId, null, null, 'account_update', [
                'display_name' => $displayName,
                'account' => $account,
                'default_franchisee_id' => $defaultFranchiseeId,
                'default_store_id' => $defaultStoreId,
                'status' => $status,
            ]);

            return $this->show($merchantUserId);
        });
    }

    public function delete(int $merchantUserId, ?int $operatorUserId = null): void
    {
        $this->assertUserExists($merchantUserId);

        DB::transaction(function () use ($merchantUserId, $operatorUserId): void {
            DB::table('merchant_users')
                ->where('id', $merchantUserId)
                ->whereNull('deleted_at')
                ->update([
                    'status' => 'disabled',
                    'deleted_at' => now(),
                    'updated_at' => now(),
                ]);

            if (Schema::hasTable('merchant_user_identities')) {
                DB::table('merchant_user_identities')
                    ->where('merchant_user_id', $merchantUserId)
                    ->update([
                        'identity_status' => 'disabled',
                        'unbound_at' => now(),
                        'updated_at' => now(),
                    ]);
            }

            if (Schema::hasTable('merchant_user_roles')) {
                DB::table('merchant_user_roles')
                    ->where('merchant_user_id', $merchantUserId)
                    ->update([
                        'status' => 'disabled',
                        'updated_at' => now(),
                    ]);
            }

            if (Schema::hasTable('merchant_user_store_scopes')) {
                DB::table('merchant_user_store_scopes')
                    ->where('merchant_user_id', $merchantUserId)
                    ->update([
                        'status' => 'disabled',
                        'updated_at' => now(),
                    ]);
            }

            $this->writePermissionLog($merchantUserId, $operatorUserId, null, null, 'account_delete', [
                'deleted_at' => now()->toDateTimeString(),
            ]);
        });
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function changeStatus(int $merchantUserId, array $payload): array
    {
        $status = $this->normalizeUserStatus($payload['status'] ?? '');

        $this->assertUserExists($merchantUserId);

        DB::table('merchant_users')
            ->where('id', $merchantUserId)
            ->whereNull('deleted_at')
            ->update([
                'status' => $status,
                'updated_at' => now(),
            ]);

        $this->writePermissionLog($merchantUserId, $payload['operator_user_id'] ?? null, null, null, 'status_update', [
            'status' => $status,
            'reason' => $payload['reason'] ?? null,
        ]);

        return $this->show($merchantUserId);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function resetPassword(int $merchantUserId, array $payload): array
    {
        $this->assertUserExists($merchantUserId);

        $password = trim((string) ($payload['password'] ?? ''));
        if ($password === '' || strlen($password) < 6) {
            throw new InvalidArgumentException('新密码至少需要 6 位。');
        }

        $identity = DB::table('merchant_user_identities')
            ->where('merchant_user_id', $merchantUserId)
            ->where('identity_type', 'account')
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->first();

        if ($identity === null) {
            throw new InvalidArgumentException('该账号没有可重置密码的登录身份。');
        }

        DB::table('merchant_user_identities')
            ->where('id', $identity->id)
            ->update([
                'credential_hash' => password_hash($password, PASSWORD_BCRYPT),
                'identity_status' => 'active',
                'updated_at' => now(),
            ]);

        DB::table('merchant_users')
            ->where('id', $merchantUserId)
            ->whereNull('deleted_at')
            ->update([
                'password_upgraded_at' => now(),
                'updated_at' => now(),
            ]);

        $this->writePermissionLog($merchantUserId, $payload['operator_user_id'] ?? null, null, null, 'password_reset', [
            'identity_id' => (int) $identity->id,
        ]);

        return $this->show($merchantUserId);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function bindRoles(int $merchantUserId, array $payload): array
    {
        $this->assertUserExists($merchantUserId);

        $roleIds = $this->normalizeIds($payload['role_ids'] ?? []);
        $franchiseeId = $this->nullableInt($payload['franchisee_id'] ?? null);
        $storeId = $this->nullableInt($payload['store_id'] ?? null);
        $membershipIdentifier = $this->nullableString($payload['membership_identifier'] ?? null);

        DB::transaction(function () use ($merchantUserId, $roleIds, $franchiseeId, $storeId, $membershipIdentifier, $payload): void {
            $this->replaceRoles($merchantUserId, $roleIds, $franchiseeId, $storeId, $membershipIdentifier);

            foreach ($roleIds as $roleId) {
                $this->writePermissionLog($merchantUserId, $payload['operator_user_id'] ?? null, $roleId, null, 'role_bind', [
                    'franchisee_id' => $franchiseeId,
                    'store_id' => $storeId,
                    'membership_identifier' => $membershipIdentifier,
                ]);
            }
        });

        return $this->show($merchantUserId);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function bindStoreScope(int $merchantUserId, array $payload): array
    {
        $this->assertUserExists($merchantUserId);

        $scopeMode = (string) ($payload['scope_mode'] ?? 'single_store');
        if (! in_array($scopeMode, ['single_store', 'multi_store', 'all_franchisee_stores', 'agent_authorized_stores'], true)) {
            throw new InvalidArgumentException('门店范围模式不合法。');
        }

        $franchiseeId = $this->nullableInt($payload['franchisee_id'] ?? null);
        $storeId = $this->nullableInt($payload['store_id'] ?? null);
        $storeIds = $this->normalizeIds($payload['store_ids'] ?? []);

        $this->replaceStoreScopes(
            merchantUserId: $merchantUserId,
            scopeMode: $scopeMode,
            franchiseeId: $franchiseeId,
            storeId: $storeId,
            storeIds: $storeIds,
            operatorUserId: $this->nullableInt($payload['operator_user_id'] ?? null),
            membershipIdentifier: $this->nullableString($payload['membership_identifier'] ?? null),
            scopeGroupKey: $this->nullableString($payload['scope_group_key'] ?? null),
            dataScopeVersion: (int) ($payload['data_scope_version'] ?? 1),
        );

        $this->writePermissionLog($merchantUserId, $payload['operator_user_id'] ?? null, null, null, 'store_scope_bind', [
            'scope_mode' => $scopeMode,
            'franchisee_id' => $franchiseeId,
            'store_id' => $storeId,
            'store_ids' => $storeIds,
        ]);

        return $this->show($merchantUserId);
    }

    /**
     * @param array<int, int> $userIds
     * @return array<int, list<array<string, mixed>>>
     */
    private function rolesByUser(array $userIds): array
    {
        if ($userIds === [] || ! Schema::hasTable('merchant_user_roles') || ! Schema::hasTable('merchant_roles')) {
            return [];
        }

        return DB::table('merchant_user_roles')
            ->join('merchant_roles', 'merchant_roles.id', '=', 'merchant_user_roles.role_id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'merchant_user_roles.franchisee_id')
            ->leftJoin('stores', 'stores.id', '=', 'merchant_user_roles.store_id')
            ->whereIn('merchant_user_roles.merchant_user_id', $userIds)
            ->orderByDesc('merchant_user_roles.updated_at')
            ->get([
                'merchant_user_roles.id',
                'merchant_user_roles.merchant_user_id',
                'merchant_user_roles.role_id',
                'merchant_roles.role_code',
                'merchant_roles.role_name',
                'merchant_roles.role_scope',
                'merchant_user_roles.membership_identifier',
                'merchant_user_roles.franchisee_id',
                'franchisees.name as franchisee_name',
                'merchant_user_roles.store_id',
                'stores.name as store_name',
                'merchant_user_roles.status',
                'merchant_user_roles.created_at',
                'merchant_user_roles.updated_at',
            ])
            ->groupBy('merchant_user_id')
            ->map(fn ($rows): array => $rows->map(fn ($row): array => [
                'id' => (int) $row->id,
                'role_id' => (int) $row->role_id,
                'role_code' => (string) $row->role_code,
                'role_name' => (string) $row->role_name,
                'role_scope' => (string) $row->role_scope,
                'membership_identifier' => $row->membership_identifier,
                'franchisee_id' => $row->franchisee_id !== null ? (int) $row->franchisee_id : null,
                'franchisee_name' => $row->franchisee_name,
                'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                'store_name' => $row->store_name,
                'status' => (string) $row->status,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ])->values()->all())
            ->all();
    }

    /**
     * @param array<int, int> $userIds
     * @return array<int, list<array<string, mixed>>>
     */
    private function storeScopesByUser(array $userIds): array
    {
        if ($userIds === [] || ! Schema::hasTable('merchant_user_store_scopes')) {
            return [];
        }

        return DB::table('merchant_user_store_scopes')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'merchant_user_store_scopes.franchisee_id')
            ->leftJoin('stores', 'stores.id', '=', 'merchant_user_store_scopes.store_id')
            ->whereIn('merchant_user_store_scopes.merchant_user_id', $userIds)
            ->orderByDesc('merchant_user_store_scopes.updated_at')
            ->get([
                'merchant_user_store_scopes.*',
                'franchisees.name as franchisee_name',
                'stores.name as store_name',
            ])
            ->groupBy('merchant_user_id')
            ->map(fn ($rows): array => $rows->map(fn ($row): array => [
                'id' => (int) $row->id,
                'membership_identifier' => $row->membership_identifier,
                'franchisee_id' => $row->franchisee_id !== null ? (int) $row->franchisee_id : null,
                'franchisee_name' => $row->franchisee_name,
                'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                'store_name' => $row->store_name,
                'scope_mode' => (string) $row->scope_mode,
                'scope_mode_text' => $this->scopeModeText((string) $row->scope_mode),
                'scope_group_key' => $row->scope_group_key,
                'store_ids_snapshot' => $this->decodeJsonArray($row->store_ids_snapshot),
                'data_scope_version' => (int) $row->data_scope_version,
                'status' => (string) $row->status,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ])->values()->all())
            ->all();
    }

    /**
     * @param array<int, int> $userIds
     * @return array<int, list<array<string, mixed>>>
     */
    private function identitiesByUser(array $userIds): array
    {
        if ($userIds === [] || ! Schema::hasTable('merchant_user_identities')) {
            return [];
        }

        return DB::table('merchant_user_identities')
            ->whereIn('merchant_user_id', $userIds)
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get([
                'id',
                'merchant_user_id',
                'identity_type',
                'identifier',
                'identity_status',
                'is_primary',
                'legacy_account_type',
                'bound_at',
                'unbound_at',
            ])
            ->groupBy('merchant_user_id')
            ->map(fn ($rows): array => $rows->map(fn ($row): array => [
                'id' => (int) $row->id,
                'identity_type' => (string) $row->identity_type,
                'identifier' => (string) $row->identifier,
                'identity_status' => (string) $row->identity_status,
                'is_primary' => (bool) $row->is_primary,
                'legacy_account_type' => $row->legacy_account_type,
                'bound_at' => $row->bound_at,
                'unbound_at' => $row->unbound_at,
            ])->values()->all())
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loginLogs(int $merchantUserId): array
    {
        if (! Schema::hasTable('merchant_login_logs')) {
            return [];
        }

        return DB::table('merchant_login_logs')
            ->where('merchant_user_id', $merchantUserId)
            ->orderByDesc('occurred_at')
            ->limit(20)
            ->get()
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'account_input' => (string) $row->account_input,
                'login_channel' => (string) $row->login_channel,
                'selected_franchisee_id' => $row->selected_franchisee_id !== null ? (int) $row->selected_franchisee_id : null,
                'selected_store_id' => $row->selected_store_id !== null ? (int) $row->selected_store_id : null,
                'successful' => (bool) $row->successful,
                'failure_reason' => $row->failure_reason,
                'request_ip' => $row->request_ip,
                'occurred_at' => $row->occurred_at,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function permissionLogs(int $merchantUserId): array
    {
        if (! Schema::hasTable('merchant_permission_logs')) {
            return [];
        }

        return DB::table('merchant_permission_logs')
            ->where('merchant_user_id', $merchantUserId)
            ->orderByDesc('occurred_at')
            ->limit(30)
            ->get()
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'operator_user_id' => $row->operator_user_id !== null ? (int) $row->operator_user_id : null,
                'role_id' => $row->role_id !== null ? (int) $row->role_id : null,
                'permission_id' => $row->permission_id !== null ? (int) $row->permission_id : null,
                'action' => (string) $row->action,
                'legacy_auth_code' => $row->legacy_auth_code,
                'change_snapshot' => $this->decodeJsonObject($row->change_snapshot),
                'occurred_at' => $row->occurred_at,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findUserRow(int $merchantUserId): ?array
    {
        if (! $this->hasCoreTables()) {
            return null;
        }

        $row = DB::table('merchant_users')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'merchant_users.default_franchisee_id')
            ->leftJoin('stores', 'stores.id', '=', 'merchant_users.default_store_id')
            ->where('merchant_users.id', $merchantUserId)
            ->whereNull('merchant_users.deleted_at')
            ->first([
                'merchant_users.id',
                'merchant_users.legacy_staff_id',
                'merchant_users.display_name',
                'merchant_users.status',
                'merchant_users.default_franchisee_id',
                'franchisees.name as default_franchisee_name',
                'merchant_users.default_store_id',
                'stores.name as default_store_name',
                'merchant_users.account_type_hint',
                'merchant_users.mobile',
                'merchant_users.last_login_at',
                'merchant_users.password_upgraded_at',
                'merchant_users.created_at',
                'merchant_users.updated_at',
            ]);

        return $row ? $this->mapUserRow((array) $row) : null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mapUserRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'legacy_staff_id' => $row['legacy_staff_id'] !== null ? (int) $row['legacy_staff_id'] : null,
            'display_name' => (string) $row['display_name'],
            'status' => (string) $row['status'],
            'default_franchisee_id' => $row['default_franchisee_id'] !== null ? (int) $row['default_franchisee_id'] : null,
            'default_franchisee_name' => $row['default_franchisee_name'] ?? null,
            'default_store_id' => $row['default_store_id'] !== null ? (int) $row['default_store_id'] : null,
            'default_store_name' => $row['default_store_name'] ?? null,
            'account_type_hint' => $row['account_type_hint'] ?? null,
            'mobile' => $row['mobile'] ?? null,
            'last_login_at' => $row['last_login_at'] ?? null,
            'password_upgraded_at' => $row['password_upgraded_at'] ?? null,
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
        ];
    }

    private function assertUserExists(int $merchantUserId): void
    {
        if ($this->findUserRow($merchantUserId) === null) {
            throw new InvalidArgumentException('商户账号不存在。');
        }
    }

    private function normalizeUserStatus(mixed $value): string
    {
        $status = (string) $value;

        if (! in_array($status, ['active', 'disabled', 'draft'], true)) {
            throw new InvalidArgumentException('账号状态不合法。');
        }

        return $status;
    }

    private function requiredString(mixed $value, string $message): string
    {
        $text = $this->nullableString($value);
        if ($text === null) {
            throw new InvalidArgumentException($message);
        }

        return $text;
    }

    private function assertIdentityUnique(string $identityType, string $identifier, ?int $ignoreMerchantUserId = null): void
    {
        if (! Schema::hasTable('merchant_user_identities')) {
            return;
        }

        $query = DB::table('merchant_user_identities')
            ->where('identity_type', $identityType)
            ->where('identifier', $identifier);

        if ($ignoreMerchantUserId !== null) {
            $query->where('merchant_user_id', '!=', $ignoreMerchantUserId);
        }

        if ($query->exists()) {
            throw new InvalidArgumentException(match ($identityType) {
                'account' => '登录账号已存在。',
                'mobile' => '手机号已存在。',
                default => '身份标识已存在。',
            });
        }
    }

    private function insertIdentity(
        int $merchantUserId,
        string $identityType,
        string $identifier,
        ?string $credentialHash,
        bool $isPrimary,
        ?string $legacyAccountType
    ): void {
        DB::table('merchant_user_identities')->insert([
            'merchant_user_id' => $merchantUserId,
            'identity_type' => $identityType,
            'identifier' => $identifier,
            'credential_hash' => $credentialHash,
            'identity_status' => 'active',
            'is_primary' => $isPrimary,
            'legacy_session_key' => null,
            'legacy_account_type' => $legacyAccountType,
            'bound_at' => now(),
            'unbound_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function syncMobileIdentity(int $merchantUserId, ?string $mobile, ?string $legacyAccountType): void
    {
        if (! Schema::hasTable('merchant_user_identities')) {
            return;
        }

        $existing = DB::table('merchant_user_identities')
            ->where('merchant_user_id', $merchantUserId)
            ->where('identity_type', 'mobile')
            ->orderByDesc('id')
            ->first();

        if ($mobile === null) {
            if ($existing !== null) {
                DB::table('merchant_user_identities')
                    ->where('id', $existing->id)
                    ->update([
                        'identity_status' => 'disabled',
                        'unbound_at' => now(),
                        'updated_at' => now(),
                    ]);
            }

            return;
        }

        if ($existing === null) {
            $this->insertIdentity($merchantUserId, 'mobile', $mobile, null, false, $legacyAccountType);
            return;
        }

        DB::table('merchant_user_identities')
            ->where('id', $existing->id)
            ->update([
                'identifier' => $mobile,
                'identity_status' => 'active',
                'legacy_account_type' => $legacyAccountType,
                'unbound_at' => null,
                'updated_at' => now(),
            ]);
    }

    private function syncAccountIdentity(int $merchantUserId, ?string $account, ?string $legacyAccountType): void
    {
        if (! Schema::hasTable('merchant_user_identities') || $account === null) {
            return;
        }

        $existing = DB::table('merchant_user_identities')
            ->where('merchant_user_id', $merchantUserId)
            ->where('identity_type', 'account')
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->first();

        if ($existing === null) {
            $this->insertIdentity($merchantUserId, 'account', $account, null, true, $legacyAccountType);
            return;
        }

        DB::table('merchant_user_identities')
            ->where('id', $existing->id)
            ->update([
                'identifier' => $account,
                'identity_status' => 'active',
                'legacy_account_type' => $legacyAccountType,
                'updated_at' => now(),
            ]);
    }

    /**
     * @param list<int> $roleIds
     */
    private function replaceRoles(
        int $merchantUserId,
        array $roleIds,
        ?int $franchiseeId,
        ?int $storeId,
        ?string $membershipIdentifier
    ): void {
        if (! Schema::hasTable('merchant_user_roles')) {
            return;
        }

        DB::table('merchant_user_roles')
            ->where('merchant_user_id', $merchantUserId)
            ->when($franchiseeId !== null, fn ($query) => $query->where('franchisee_id', $franchiseeId))
            ->when($storeId !== null, fn ($query) => $query->where('store_id', $storeId))
            ->update([
                'status' => 'disabled',
                'updated_at' => now(),
            ]);

        foreach ($roleIds as $roleId) {
            DB::table('merchant_user_roles')->insert([
                'merchant_user_id' => $merchantUserId,
                'role_id' => $roleId,
                'membership_identifier' => $membershipIdentifier,
                'franchisee_id' => $franchiseeId,
                'store_id' => $storeId,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * @param list<int> $storeIds
     */
    private function replaceStoreScopes(
        int $merchantUserId,
        string $scopeMode,
        ?int $franchiseeId,
        ?int $storeId,
        array $storeIds,
        ?int $operatorUserId,
        ?string $membershipIdentifier,
        ?string $scopeGroupKey = null,
        int $dataScopeVersion = 1
    ): void {
        if (! Schema::hasTable('merchant_user_store_scopes')) {
            return;
        }

        DB::table('merchant_user_store_scopes')
            ->where('merchant_user_id', $merchantUserId)
            ->update([
                'status' => 'disabled',
                'updated_at' => now(),
            ]);

        DB::table('merchant_user_store_scopes')->insert([
            'merchant_user_id' => $merchantUserId,
            'membership_identifier' => $membershipIdentifier,
            'franchisee_id' => $franchiseeId,
            'store_id' => $storeId,
            'scope_mode' => $scopeMode,
            'scope_group_key' => $scopeGroupKey ?? sprintf('manual-%d-%s', $merchantUserId, now()->timestamp),
            'store_ids_snapshot' => $storeIds !== [] ? json_encode($storeIds, JSON_UNESCAPED_UNICODE) : null,
            'authorized_by_type' => 'manual',
            'authorized_by_id' => $operatorUserId,
            'legacy_staff_id' => null,
            'legacy_auth_store_id' => null,
            'legacy_rate_snapshot' => null,
            'data_scope_version' => $dataScopeVersion,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function writePermissionLog(
        int $merchantUserId,
        mixed $operatorUserId,
        ?int $roleId,
        ?int $permissionId,
        string $action,
        array $snapshot
    ): void {
        if (! Schema::hasTable('merchant_permission_logs')) {
            return;
        }

        DB::table('merchant_permission_logs')->insert([
            'merchant_user_id' => $merchantUserId,
            'operator_user_id' => $this->nullableInt($operatorUserId),
            'role_id' => $roleId,
            'permission_id' => $permissionId,
            'action' => $action,
            'legacy_auth_code' => null,
            'change_snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function roleSummary(array $roles): string
    {
        $activeRoles = array_values(array_filter($roles, static fn (array $role): bool => $role['status'] === 'active'));
        if ($activeRoles === []) {
            return '未绑定角色';
        }

        return implode('、', array_values(array_unique(array_map(static fn (array $role): string => (string) $role['role_name'], $activeRoles))));
    }

    private function scopeSummary(array $scopes): string
    {
        $activeScopes = array_values(array_filter($scopes, static fn (array $scope): bool => $scope['status'] === 'active'));
        if ($activeScopes === []) {
            return '未配置门店范围';
        }

        return implode('、', array_values(array_unique(array_map(static fn (array $scope): string => (string) $scope['scope_mode_text'], $activeScopes))));
    }

    private function userStatusText(string $status): string
    {
        return match ($status) {
            'active' => '已启用',
            'disabled' => '已停用',
            'draft' => '草稿',
            default => $status,
        };
    }

    private function scopeModeText(string $scopeMode): string
    {
        return match ($scopeMode) {
            'single_store' => '单门店',
            'multi_store' => '多门店',
            'all_franchisee_stores' => '加盟商全部门店',
            'agent_authorized_stores' => '代理授权门店',
            default => $scopeMode,
        };
    }

    private function hasCoreTables(): bool
    {
        return Schema::hasTable('merchant_users') && Schema::hasTable('merchant_user_identities');
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function emptyPaginatedResult(array $filters): array
    {
        return [
            'items' => [],
            'meta' => [
                'current_page' => max(1, (int) ($filters['page'] ?? 1)),
                'page_size' => max(1, min(100, (int) ($filters['page_size'] ?? 20))),
                'total' => 0,
                'total_pages' => 0,
            ],
        ];
    }

    /**
     * @return list<int>
     */
    private function normalizeIds(mixed $values): array
    {
        if (! is_array($values)) {
            $values = [$values];
        }

        return array_values(array_unique(array_filter(array_map(
            static fn (mixed $value): int => (int) $value,
            $values
        ), static fn (int $value): bool => $value > 0)));
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    /**
     * @return list<int>
     */
    private function decodeJsonArray(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $decoded = json_decode((string) $value, true);
        if (! is_array($decoded)) {
            return [];
        }

        return $this->normalizeIds($decoded);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJsonObject(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : null;
    }
}
