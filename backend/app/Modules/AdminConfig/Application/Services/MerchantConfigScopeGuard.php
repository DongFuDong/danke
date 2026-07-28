<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Application\Services;

use App\Modules\AdminConfig\Domain\Entities\ConfigScopeBinding;
use App\Modules\AdminConfig\Domain\Enums\ConfigScopeType;
use App\Modules\MerchantAccount\Application\Services\MerchantDataScopeService;
use App\Shared\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

class MerchantConfigScopeGuard
{
    public const ERROR_CODE_SCOPE_DENIED = 140304;

    public function __construct(
        private readonly MerchantDataScopeService $merchantDataScopeService,
    ) {
    }

    /**
     * @param array<string, mixed> $merchantContext
     * @return array<string, mixed>
     */
    public function assertEditable(ConfigScopeBinding $binding, array $merchantContext = []): array
    {
        $dataScope = $this->merchantDataScopeService->resolveVisibleStores(
            context: $merchantContext,
            legacyAuthRows: $this->normalizeRows($merchantContext['legacy_staff_auth_rows'] ?? []),
            legacyStoreRows: $this->normalizeRows($merchantContext['legacy_staff_store_rows'] ?? []),
        );

        $visibleStoreIds = $dataScope->visibleStoreIds;
        $franchiseeId = $dataScope->franchiseeId;
        $allowed = match ($binding->scopeType) {
            ConfigScopeType::PLATFORM => false,
            ConfigScopeType::FRANCHISEE => $binding->franchiseeId !== null && $binding->franchiseeId === $franchiseeId,
            ConfigScopeType::STORE => $binding->storeId !== null && in_array($binding->storeId, $visibleStoreIds, true),
            ConfigScopeType::CATEGORY => $binding->storeId !== null && in_array($binding->storeId, $visibleStoreIds, true),
        };

        if (! $allowed) {
            throw new ApiException(
                errorCode: self::ERROR_CODE_SCOPE_DENIED,
                message: 'Merchant config scope exceeds the B21 editable range.',
                status: Response::HTTP_FORBIDDEN,
                errors: [
                    'scope' => $binding->toArray(),
                    'visible_store_ids' => $visibleStoreIds,
                    'franchisee_id' => $franchiseeId,
                ],
                data: [
                    'module' => 'AdminConfig',
                    'surface' => 'merchant_scope_guard',
                    'supported_by_b21_data_scope' => true,
                ],
            );
        }

        return [
            'module' => 'AdminConfig',
            'surface' => 'merchant_scope_guard',
            'status' => 'allowed',
            'supported_by_b21_data_scope' => true,
            'scope' => $binding->toArray(),
            'visible_store_ids' => $visibleStoreIds,
            'franchisee_id' => $franchiseeId,
            'data_scope_version' => $dataScope->dataScopeVersion,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function normalizeRows(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $normalized = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $normalized[] = $row;
            }
        }

        return $normalized;
    }
}
