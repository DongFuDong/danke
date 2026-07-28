<?php

declare(strict_types=1);

namespace App\Modules\System\Domain\DTO;

final readonly class AdminPermissionSummary
{
    /**
     * @param array<int, string> $permissions
     */
    public function __construct(
        public array $permissions,
    ) {}

    /**
     * @return array<int, string>
     */
    public function menuPermissions(): array
    {
        return $this->filterByPrefix('menu.');
    }

    /**
     * @return array<int, string>
     */
    public function pagePermissions(): array
    {
        return $this->filterByPrefix('page.');
    }

    /**
     * @return array<int, string>
     */
    public function actionPermissions(): array
    {
        return $this->filterByPrefix('action.');
    }

    public function has(string $permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function toArray(): array
    {
        return [
            'permissions' => $this->permissions,
            'menu_permissions' => $this->menuPermissions(),
            'page_permissions' => $this->pagePermissions(),
            'action_permissions' => $this->actionPermissions(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function filterByPrefix(string $prefix): array
    {
        return array_values(array_filter(
            $this->permissions,
            static fn (string $permission): bool => str_starts_with($permission, $prefix)
        ));
    }
}
