<?php

declare(strict_types=1);

namespace App\Modules\System\Application\Services;

use App\Modules\System\Domain\Enums\AdminRoleCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class AdminAccountService
{
    public function __construct(
        private readonly AdminRbacCatalog $rbacCatalog,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function index(array $filters = []): array
    {
        if (! Schema::hasTable('admin_accounts')) {
            return [
                'items' => [],
                'meta' => [
                    'current_page' => 1,
                    'page_size' => 20,
                    'total' => 0,
                    'total_pages' => 0,
                ],
            ];
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $pageSize = max(1, min(100, (int) ($filters['page_size'] ?? 20)));

        $query = DB::table('admin_accounts')
            ->whereNull('deleted_at');

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where(function ($nested) use ($keyword): void {
                $nested
                    ->where('username', 'like', '%' . $keyword . '%')
                    ->orWhere('display_name', 'like', '%' . $keyword . '%');
            });
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $query->where('status', $status);
        }

        $roleCode = trim((string) ($filters['role_code'] ?? ''));
        if ($roleCode !== '') {
            $query->where('role_code', $roleCode);
        }

        $total = (clone $query)->count();
        $items = $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->forPage($page, $pageSize)
            ->get()
            ->map(fn ($row): array => $this->mapRow((array) $row))
            ->all();

        return [
            'items' => $items,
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
    public function show(int $accountId): array
    {
        $row = DB::table('admin_accounts')
            ->where('id', $accountId)
            ->whereNull('deleted_at')
            ->first();

        if ($row === null) {
            throw new InvalidArgumentException('平台账号不存在。');
        }

        return $this->mapRow((array) $row);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function store(array $payload): array
    {
        $this->ensureTableExists();

        $displayName = $this->requiredString($payload['display_name'] ?? null, '账号名称不能为空。');
        $username = $this->requiredString($payload['username'] ?? null, '登录账号不能为空。');
        $password = $this->requiredString($payload['password'] ?? null, '登录密码不能为空。');
        $roleCode = $this->normalizeRoleCode($payload['role_code'] ?? 'platform_admin');
        $status = $this->normalizeStatus($payload['status'] ?? 'active');

        if (mb_strlen($password) < 6) {
            throw new InvalidArgumentException('登录密码至少需要 6 位。');
        }

        $this->assertUsernameUnique($username);

        $accountId = (int) DB::table('admin_accounts')->insertGetId([
            'username' => $username,
            'display_name' => $displayName,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT),
            'role_code' => $roleCode,
            'status' => $status,
            'last_login_at' => null,
            'password_changed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        return $this->show($accountId);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function update(int $accountId, array $payload): array
    {
        $existing = $this->show($accountId);

        $displayName = $this->requiredString($payload['display_name'] ?? null, '账号名称不能为空。');
        $username = $this->requiredString($payload['username'] ?? null, '登录账号不能为空。');
        $roleCode = $this->normalizeRoleCode($payload['role_code'] ?? ($existing['role_code'] ?? 'platform_admin'));
        $status = $this->normalizeStatus($payload['status'] ?? ($existing['status'] ?? 'active'));

        $this->assertUsernameUnique($username, $accountId);

        DB::table('admin_accounts')
            ->where('id', $accountId)
            ->whereNull('deleted_at')
            ->update([
                'username' => $username,
                'display_name' => $displayName,
                'role_code' => $roleCode,
                'status' => $status,
                'updated_at' => now(),
            ]);

        return $this->show($accountId);
    }

    public function delete(int $accountId): void
    {
        $this->show($accountId);

        DB::table('admin_accounts')
            ->where('id', $accountId)
            ->whereNull('deleted_at')
            ->update([
                'status' => 'disabled',
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function changeStatus(int $accountId, array $payload): array
    {
        $this->show($accountId);

        DB::table('admin_accounts')
            ->where('id', $accountId)
            ->whereNull('deleted_at')
            ->update([
                'status' => $this->normalizeStatus($payload['status'] ?? ''),
                'updated_at' => now(),
            ]);

        return $this->show($accountId);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function resetPassword(int $accountId, array $payload): array
    {
        $this->show($accountId);

        $password = $this->requiredString($payload['password'] ?? null, '新密码不能为空。');
        if (mb_strlen($password) < 6) {
            throw new InvalidArgumentException('新密码至少需要 6 位。');
        }

        DB::table('admin_accounts')
            ->where('id', $accountId)
            ->whereNull('deleted_at')
            ->update([
                'password_hash' => password_hash($password, PASSWORD_BCRYPT),
                'password_changed_at' => now(),
                'updated_at' => now(),
            ]);

        return $this->show($accountId);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findActiveByUsername(string $username): ?array
    {
        if (! Schema::hasTable('admin_accounts')) {
            return null;
        }

        $row = DB::table('admin_accounts')
            ->where('username', $username)
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->first();

        return $row ? $this->mapRow((array) $row, includeSensitive: true) : null;
    }

    public function markLoginSuccess(int $accountId): void
    {
        if (! Schema::hasTable('admin_accounts')) {
            return;
        }

        DB::table('admin_accounts')
            ->where('id', $accountId)
            ->whereNull('deleted_at')
            ->update([
                'last_login_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mapRow(array $row, bool $includeSensitive = false): array
    {
        $roleCode = (string) ($row['role_code'] ?? 'platform_admin');
        $role = $this->rbacCatalog->resolveRole($roleCode);

        $data = [
            'id' => (int) $row['id'],
            'username' => (string) $row['username'],
            'display_name' => (string) $row['display_name'],
            'role_code' => $role->value,
            'role_name' => $role->label(),
            'status' => (string) $row['status'],
            'status_text' => $this->statusText((string) $row['status']),
            'last_login_at' => $row['last_login_at'] ?? null,
            'password_changed_at' => $row['password_changed_at'] ?? null,
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
        ];

        if ($includeSensitive) {
            $data['password_hash'] = (string) ($row['password_hash'] ?? '');
        }

        return $data;
    }

    private function ensureTableExists(): void
    {
        if (! Schema::hasTable('admin_accounts')) {
            throw new InvalidArgumentException('平台账号表未初始化，请先执行迁移。');
        }
    }

    private function assertUsernameUnique(string $username, ?int $ignoreId = null): void
    {
        $query = DB::table('admin_accounts')
            ->where('username', $username)
            ->whereNull('deleted_at');

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw new InvalidArgumentException('登录账号已存在。');
        }
    }

    private function requiredString(mixed $value, string $message): string
    {
        $text = trim((string) ($value ?? ''));
        if ($text === '') {
            throw new InvalidArgumentException($message);
        }

        return $text;
    }

    private function normalizeStatus(mixed $value): string
    {
        $status = (string) $value;
        if (! in_array($status, ['active', 'disabled', 'draft'], true)) {
            throw new InvalidArgumentException('账号状态不合法。');
        }

        return $status;
    }

    private function normalizeRoleCode(mixed $value): string
    {
        return $this->rbacCatalog->resolveRole((string) $value)->value;
    }

    private function statusText(string $status): string
    {
        return match ($status) {
            'active' => '已启用',
            'disabled' => '已停用',
            'draft' => '草稿',
            default => $status,
        };
    }
}
