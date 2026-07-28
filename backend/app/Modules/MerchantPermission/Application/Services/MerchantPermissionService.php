<?php

declare(strict_types=1);

namespace App\Modules\MerchantPermission\Application\Services;

use App\Modules\MerchantPermission\Application\Mappers\LegacyAuthCodeMapper;
use App\Modules\MerchantPermission\Domain\Enums\PermissionCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class MerchantPermissionService
{
    public function __construct(
        private readonly LegacyAuthCodeMapper $legacyAuthCodeMapper,
        private readonly PermissionChecker $permissionChecker,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function index(array $filters = []): array
    {
        return [
            'permission_codes' => $this->permissionCatalog($filters),
            'roles' => $this->roleTemplates($filters),
            'legacy_mapping_count' => count($this->legacyAuthCodeMapper->all()),
            'menu_and_action_are_separate' => true,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function permissionCatalog(array $filters = []): array
    {
        if (Schema::hasTable('merchant_permissions')) {
            $query = DB::table('merchant_permissions');

            $status = trim((string) ($filters['status'] ?? 'active'));
            if ($status !== '') {
                $query->where('status', $status);
            }

            $domain = trim((string) ($filters['resource_domain'] ?? ''));
            if ($domain !== '') {
                $query->where('resource_domain', $domain);
            }

            return $query
                ->orderBy('resource_domain')
                ->orderBy('permission_scope')
                ->orderBy('permission_code')
                ->get()
                ->map(fn ($row): array => [
                    'id' => (int) $row->id,
                    'code' => (string) $row->permission_code,
                    'label' => (string) $row->permission_name,
                    'category' => (string) ($row->resource_domain ?? 'merchant'),
                    'scope' => (string) $row->permission_scope,
                    'status' => (string) $row->status,
                    'description' => $row->description,
                ])
                ->all();
        }

        return array_map(
            static fn (PermissionCode $permission): array => [
                'id' => null,
                'code' => $permission->value,
                'label' => $permission->label(),
                'category' => $permission->category(),
                'scope' => $permission->scope(),
                'status' => 'active',
                'description' => null,
            ],
            PermissionCode::cases()
        );
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function roleTemplates(array $filters = []): array
    {
        if (! Schema::hasTable('merchant_roles')) {
            return [];
        }

        $query = DB::table('merchant_roles');

        $status = trim((string) ($filters['role_status'] ?? ''));
        if ($status !== '') {
            $query->where('status', $status);
        }

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where(function ($nested) use ($keyword): void {
                $nested
                    ->where('role_code', 'like', '%' . $keyword . '%')
                    ->orWhere('role_name', 'like', '%' . $keyword . '%');
            });
        }

        $roles = $query
            ->orderByDesc('is_system')
            ->orderBy('role_code')
            ->get()
            ->map(fn ($row): array => $this->mapRoleRow((array) $row))
            ->all();

        $roleIds = array_map(static fn (array $role): int => (int) $role['id'], $roles);
        $permissionsByRole = $this->permissionsByRole($roleIds);

        return array_map(function (array $role) use ($permissionsByRole): array {
            $permissions = $permissionsByRole[(int) $role['id']] ?? [];

            return $role + [
                'permissions' => $permissions,
                'permission_codes' => array_map(static fn (array $permission): string => (string) $permission['code'], $permissions),
                'permission_count' => count($permissions),
            ];
        }, $roles);
    }

    /**
     * @return array<string, mixed>
     */
    public function roleDetail(int $roleId): array
    {
        if (! Schema::hasTable('merchant_roles')) {
            throw new InvalidArgumentException('角色模板表不存在。');
        }

        $role = DB::table('merchant_roles')->where('id', $roleId)->first();
        if ($role === null) {
            throw new InvalidArgumentException('角色模板不存在。');
        }

        $roleData = $this->mapRoleRow((array) $role);
        $permissions = $this->permissionsByRole([$roleId])[$roleId] ?? [];

        return $roleData + [
            'permissions' => $permissions,
            'permission_codes' => array_map(static fn (array $permission): string => (string) $permission['code'], $permissions),
            'permission_count' => count($permissions),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateRole(int $roleId, array $payload): array
    {
        if (! Schema::hasTable('merchant_roles')) {
            throw new InvalidArgumentException('角色模板表不存在。');
        }

        if (DB::table('merchant_roles')->where('id', $roleId)->doesntExist()) {
            throw new InvalidArgumentException('角色模板不存在。');
        }

        $updates = [
            'role_name' => trim((string) ($payload['role_name'] ?? '')),
            'role_scope' => (string) ($payload['role_scope'] ?? 'merchant'),
            'status' => (string) ($payload['status'] ?? 'active'),
            'description' => $payload['description'] ?? null,
            'updated_at' => now(),
        ];

        if ($updates['role_name'] === '') {
            throw new InvalidArgumentException('角色名称不能为空。');
        }

        DB::transaction(function () use ($roleId, $payload, $updates): void {
            DB::table('merchant_roles')->where('id', $roleId)->update($updates);

            if (array_key_exists('permission_ids', $payload)) {
                $permissionIds = $this->normalizeIds($payload['permission_ids']);
                DB::table('merchant_role_permissions')->where('role_id', $roleId)->delete();

                foreach ($permissionIds as $permissionId) {
                    DB::table('merchant_role_permissions')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                        'grant_source' => 'role',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        return $this->roleDetail($roleId);
    }

    /**
     * @return array<string, mixed>
     */
    public function legacyMap(): array
    {
        $mapping = $this->legacyAuthCodeMapper->all();
        $flatPermissions = [];

        foreach ($mapping as $code => $definition) {
            $flatPermissions[$code] = $definition['permission_codes'];
        }

        return [
            'legacy_auth_codes' => $mapping,
            'flat_permission_codes' => $flatPermissions,
            'decision_summary' => $this->permissionChecker->buildDecisionSummary(
                array_values(array_unique(array_merge(...array_values($flatPermissions))))
            ),
        ];
    }

    /**
     * @param array<int, int> $roleIds
     * @return array<int, list<array<string, mixed>>>
     */
    private function permissionsByRole(array $roleIds): array
    {
        if ($roleIds === [] || ! Schema::hasTable('merchant_role_permissions') || ! Schema::hasTable('merchant_permissions')) {
            return [];
        }

        return DB::table('merchant_role_permissions')
            ->join('merchant_permissions', 'merchant_permissions.id', '=', 'merchant_role_permissions.permission_id')
            ->whereIn('merchant_role_permissions.role_id', $roleIds)
            ->orderBy('merchant_permissions.resource_domain')
            ->orderBy('merchant_permissions.permission_code')
            ->get([
                'merchant_role_permissions.role_id',
                'merchant_role_permissions.permission_id',
                'merchant_role_permissions.grant_source',
                'merchant_permissions.permission_code',
                'merchant_permissions.permission_name',
                'merchant_permissions.permission_scope',
                'merchant_permissions.resource_domain',
                'merchant_permissions.status',
            ])
            ->groupBy('role_id')
            ->map(fn ($rows): array => $rows->map(fn ($row): array => [
                'id' => (int) $row->permission_id,
                'code' => (string) $row->permission_code,
                'label' => (string) $row->permission_name,
                'scope' => (string) $row->permission_scope,
                'category' => (string) ($row->resource_domain ?? 'merchant'),
                'status' => (string) $row->status,
                'grant_source' => (string) $row->grant_source,
            ])->values()->all())
            ->all();
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mapRoleRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'role_code' => (string) $row['role_code'],
            'role_name' => (string) $row['role_name'],
            'role_scope' => (string) $row['role_scope'],
            'status' => (string) $row['status'],
            'status_text' => $row['status'] === 'active' ? '启用' : '停用',
            'is_system' => (bool) $row['is_system'],
            'description' => $row['description'] ?? null,
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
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
}
