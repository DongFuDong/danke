<?php

declare(strict_types=1);

namespace App\Modules\System\Domain\DTO;

use App\Modules\System\Domain\Enums\AdminRoleCode;

final readonly class AdminAccountContext
{
    public function __construct(
        public int $id,
        public string $username,
        public string $displayName,
        public AdminRoleCode $role,
        public AdminPermissionSummary $permissionSummary,
        public AdminDataScope $dataScope,
        public string $token,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function accountArray(): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'display_name' => $this->displayName,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function roleArray(): array
    {
        return [
            'code' => $this->role->value,
            'name' => $this->role->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'account' => $this->accountArray(),
            'role' => $this->roleArray(),
            'permission_summary' => $this->permissionSummary->toArray(),
            'data_scope' => $this->dataScope->toArray(),
        ];
    }
}
