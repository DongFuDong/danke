<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Application\Mappers;

use App\Modules\MerchantAccount\Domain\DTO\StoreScope;

class LegacyStaffStoreMapper
{
    /**
     * @param list<array<string, mixed>> $legacyAuthRows
     * @param list<array<string, mixed>> $legacyStoreRows
     * @param array<string, mixed> $context
     * @return list<StoreScope>
     */
    public function mapLegacyScopeRows(
        array $legacyAuthRows,
        array $legacyStoreRows,
        array $context = []
    ): array {
        $scopes = [];

        foreach ($legacyAuthRows as $legacyAuthRow) {
            $scopes[] = $this->mapLegacyAuthRow($legacyAuthRow, $context);
        }

        $groupedStoreRows = $this->groupLegacyStoreRows($legacyStoreRows, $context);

        foreach ($groupedStoreRows as $group) {
            $scopes[] = $this->mapLegacyStoreGroup($group, $context);
        }

        return $scopes;
    }

    /**
     * @param array<string, mixed> $legacyAuthRow
     * @param array<string, mixed> $context
     */
    private function mapLegacyAuthRow(array $legacyAuthRow, array $context): StoreScope
    {
        $scopeMode = $this->normalizeScopeMode(
            $legacyAuthRow['scope_mode'] ?? $legacyAuthRow['data_scope_mode'] ?? null,
            $legacyAuthRow
        );
        $storeId = $this->readInt($legacyAuthRow, 'store_id');

        return new StoreScope(
            scopeMode: $scopeMode,
            merchantUserId: $this->readInt($legacyAuthRow, 'merchant_user_id')
                ?? $this->readInt($legacyAuthRow, 'staff_id')
                ?? $this->readInt($context, 'merchant_user_id'),
            membershipIdentifier: $this->readString($legacyAuthRow, ['membership_identifier'])
                ?? $this->readString($context, ['membership_identifier']),
            franchiseeId: $this->readInt($legacyAuthRow, 'franchisee_id')
                ?? $this->readInt($legacyAuthRow, 'com_id')
                ?? $this->readInt($context, 'franchisee_id'),
            storeId: $storeId,
            storeIds: $storeId === null ? [] : [$storeId],
            source: 'hy_staff_auth',
            legacyStaffId: $this->readInt($legacyAuthRow, 'staff_id'),
            legacyAuthStoreId: $storeId,
            metadata: [
                'legacy_table' => 'hy_staff_auth',
                'legacy_auth' => $legacyAuthRow['auth'] ?? null,
                'legacy_scope_mode' => $legacyAuthRow['scope_mode'] ?? null,
            ],
        );
    }

    /**
     * @param list<array<string, mixed>> $group
     * @param array<string, mixed> $context
     */
    private function mapLegacyStoreGroup(array $group, array $context): StoreScope
    {
        $firstRow = $group[0] ?? [];
        $storeIds = [];
        $rateSnapshots = [];

        foreach ($group as $legacyStoreRow) {
            $storeId = $this->readInt($legacyStoreRow, 'store_id');
            if ($storeId !== null) {
                $storeIds[] = $storeId;
            }

            $rate = $legacyStoreRow['rate'] ?? null;
            if ($rate !== null && $rate !== '') {
                $rateSnapshots[] = $rate;
            }
        }

        $storeIds = array_values(array_unique($storeIds));
        $scopeMode = $this->normalizeScopeMode(
            $firstRow['scope_mode'] ?? null,
            $firstRow,
            count($storeIds)
        );

        return new StoreScope(
            scopeMode: $scopeMode,
            merchantUserId: $this->readInt($firstRow, 'merchant_user_id')
                ?? $this->readInt($firstRow, 'staff_id')
                ?? $this->readInt($context, 'merchant_user_id'),
            membershipIdentifier: $this->readString($firstRow, ['membership_identifier'])
                ?? $this->readString($context, ['membership_identifier']),
            franchiseeId: $this->readInt($firstRow, 'franchisee_id')
                ?? $this->readInt($firstRow, 'com_id')
                ?? $this->readInt($context, 'franchisee_id'),
            storeId: count($storeIds) === 1 ? $storeIds[0] : null,
            storeIds: $storeIds,
            source: 'hy_staff_store',
            legacyStaffId: $this->readInt($firstRow, 'staff_id'),
            legacyAuthStoreId: count($storeIds) === 1 ? $storeIds[0] : null,
            metadata: [
                'legacy_table' => 'hy_staff_store',
                'legacy_rate_snapshot' => $rateSnapshots,
                'rate_is_not_permission_truth' => true,
            ],
        );
    }

    /**
     * @param list<array<string, mixed>> $legacyStoreRows
     * @param array<string, mixed> $context
     * @return list<list<array<string, mixed>>>
     */
    private function groupLegacyStoreRows(array $legacyStoreRows, array $context): array
    {
        if ($legacyStoreRows === []) {
            return [];
        }

        $groups = [];

        foreach ($legacyStoreRows as $legacyStoreRow) {
            $groupKey = implode(':', [
                (string) ($legacyStoreRow['staff_id'] ?? $context['merchant_user_id'] ?? 'unknown'),
                (string) ($legacyStoreRow['membership_identifier'] ?? $context['membership_identifier'] ?? 'shared'),
                (string) ($legacyStoreRow['com_id'] ?? $legacyStoreRow['franchisee_id'] ?? $context['franchisee_id'] ?? 'shared'),
                (string) ($legacyStoreRow['scope_mode'] ?? 'legacy-store'),
            ]);

            $groups[$groupKey] ??= [];
            $groups[$groupKey][] = $legacyStoreRow;
        }

        return array_values($groups);
    }

    private function normalizeScopeMode(
        mixed $scopeMode,
        array $legacyRow,
        ?int $storeCount = null
    ): string {
        $normalized = is_string($scopeMode) ? strtolower(trim($scopeMode)) : '';

        if ($normalized !== '') {
            return match ($normalized) {
                'single', 'single_store' => 'single_store',
                'multi', 'multi_store' => 'multi_store',
                'all', 'all_stores', 'all_franchisee_stores' => 'all_franchisee_stores',
                'agent', 'agent_authorized', 'agent_authorized_stores' => 'agent_authorized_stores',
                default => $normalized,
            };
        }

        if ($this->readBool($legacyRow['is_all_stores'] ?? null) || $this->readBool($legacyRow['all_store_access'] ?? null)) {
            return 'all_franchisee_stores';
        }

        if ($this->readBool($legacyRow['is_agent_authorized'] ?? null) || $this->readBool($legacyRow['agent_authorized'] ?? null)) {
            return 'agent_authorized_stores';
        }

        if (($storeCount ?? 0) > 1) {
            return 'multi_store';
        }

        return 'single_store';
    }

    /**
     * @param array<string, mixed> $row
     * @param list<string> $keys
     */
    private function readString(array $row, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = $row[$key] ?? null;

            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function readInt(array $row, string $key): ?int
    {
        $value = $row[$key] ?? null;

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }

    private function readBool(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true'], true);
    }
}
