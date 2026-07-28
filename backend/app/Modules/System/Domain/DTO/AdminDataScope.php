<?php

declare(strict_types=1);

namespace App\Modules\System\Domain\DTO;

use App\Modules\System\Domain\Enums\AdminDataScopeLevel;

final readonly class AdminDataScope
{
    /**
     * @param array<int, int> $franchiseeIds
     * @param array<int, int> $storeIds
     */
    public function __construct(
        public AdminDataScopeLevel $level,
        public array $franchiseeIds = [],
        public array $storeIds = [],
    ) {}

    public static function platform(): self
    {
        return new self(AdminDataScopeLevel::PLATFORM);
    }

    /**
     * @param array<int, int|string> $franchiseeIds
     */
    public static function franchisees(array $franchiseeIds): self
    {
        return new self(
            AdminDataScopeLevel::FRANCHISEE,
            self::normalizeIds($franchiseeIds),
        );
    }

    /**
     * @param array<int, int|string> $storeIds
     * @param array<int, int|string> $franchiseeIds
     */
    public static function stores(array $storeIds, array $franchiseeIds = []): self
    {
        return new self(
            AdminDataScopeLevel::STORE,
            self::normalizeIds($franchiseeIds),
            self::normalizeIds($storeIds),
        );
    }

    public function canAccessFranchisee(int|string|null $franchiseeId): bool
    {
        if ($this->level === AdminDataScopeLevel::PLATFORM || $franchiseeId === null || $franchiseeId === '') {
            return true;
        }

        return in_array((int) $franchiseeId, $this->franchiseeIds, true);
    }

    public function canAccessStore(int|string|null $storeId): bool
    {
        if ($this->level === AdminDataScopeLevel::PLATFORM || $storeId === null || $storeId === '') {
            return true;
        }

        if ($this->level === AdminDataScopeLevel::FRANCHISEE) {
            return true;
        }

        return in_array((int) $storeId, $this->storeIds, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'level' => $this->level->value,
            'level_label' => $this->level->label(),
            'franchisee_ids' => $this->franchiseeIds,
            'store_ids' => $this->storeIds,
        ];
    }

    /**
     * @param array<int, int|string> $ids
     * @return array<int, int>
     */
    private static function normalizeIds(array $ids): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (int|string $id): int => (int) $id, $ids),
            static fn (int $id): bool => $id > 0
        )));
    }
}
