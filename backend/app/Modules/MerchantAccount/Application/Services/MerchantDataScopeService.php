<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Application\Services;

use App\Modules\MerchantAccount\Application\Mappers\LegacyStaffStoreMapper;
use App\Modules\MerchantAccount\Domain\DTO\CurrentStoreContext;
use App\Modules\MerchantAccount\Domain\DTO\DataScopeResult;
use App\Modules\MerchantAccount\Domain\DTO\StoreScope;
use App\Shared\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

class MerchantDataScopeService
{
    public const ERROR_CODE_STORE_SCOPE_DENIED = 140302;

    public function __construct(
        private readonly LegacyStaffStoreMapper $legacyStaffStoreMapper,
    ) {
    }

    /**
     * Placeholder check for whether the merchant can access the requested store.
     *
     * @param array<string, mixed> $context
     * @param list<array<string, mixed>> $legacyAuthRows
     * @param list<array<string, mixed>> $legacyStoreRows
     */
    public function assertStoreAccessible(
        array $context = [],
        array $legacyAuthRows = [],
        array $legacyStoreRows = []
    ): DataScopeResult {
        $result = $this->buildDataScopeResult($context, $legacyAuthRows, $legacyStoreRows);

        if (! $result->requestedStoreAllowed) {
            throw new ApiException(
                errorCode: self::ERROR_CODE_STORE_SCOPE_DENIED,
                message: 'Requested store is outside the current merchant data scope.',
                status: Response::HTTP_FORBIDDEN,
                errors: [
                    'requested_store_id' => $result->requestedStoreId,
                    'visible_store_ids' => $result->visibleStoreIds,
                    'requested_store_narrows_only' => $result->requestedStoreNarrowsOnly,
                ],
                data: $result->toArray(),
            );
        }

        return $result;
    }

    /**
     * Placeholder visible-store resolver for merchant store-scoped APIs.
     *
     * @param array<string, mixed> $context
     * @param list<array<string, mixed>> $legacyAuthRows
     * @param list<array<string, mixed>> $legacyStoreRows
     */
    public function resolveVisibleStores(
        array $context = [],
        array $legacyAuthRows = [],
        array $legacyStoreRows = []
    ): DataScopeResult {
        return $this->buildDataScopeResult($context, $legacyAuthRows, $legacyStoreRows);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function resolveCurrentStoreContext(array $context = []): CurrentStoreContext
    {
        $requestedStoreId = $this->readNullableInt($context['requested_store_id'] ?? null);
        $currentStoreId = $this->readNullableInt($context['current_store_id'] ?? null);
        $resolvedFrom = $requestedStoreId !== null ? 'request' : 'session';

        if ($requestedStoreId !== null && $currentStoreId !== null && $requestedStoreId !== $currentStoreId) {
            $resolvedFrom = 'request_narrowed_session';
        }

        return new CurrentStoreContext(
            merchantUserId: $this->readNullableInt($context['merchant_user_id'] ?? null),
            membershipIdentifier: $this->readNullableString($context['membership_identifier'] ?? null),
            franchiseeId: $this->readNullableInt($context['franchisee_id'] ?? null),
            currentStoreId: $currentStoreId,
            requestedStoreId: $requestedStoreId,
            dataScopeVersion: $this->readPositiveInt($context['data_scope_version'] ?? null, 1),
            resolvedFrom: $resolvedFrom,
            metadata: [
                'header_store_id' => $this->readNullableInt($context['header_store_id'] ?? null),
                'payload_store_id' => $this->readNullableInt($context['payload_store_id'] ?? null),
                'store_id_can_only_narrow_scope' => true,
            ],
        );
    }

    /**
     * @param array<string, mixed> $context
     * @param list<array<string, mixed>> $legacyAuthRows
     * @param list<array<string, mixed>> $legacyStoreRows
     */
    private function buildDataScopeResult(
        array $context,
        array $legacyAuthRows,
        array $legacyStoreRows
    ): DataScopeResult {
        $currentContext = $this->resolveCurrentStoreContext($context);
        $scopes = $this->resolveScopes($context, $legacyAuthRows, $legacyStoreRows, $currentContext);
        $visibleStoreIds = $this->flattenVisibleStoreIds($scopes, $context);
        $requestedStoreId = $currentContext->requestedStoreId;
        $requestedAllowed = $requestedStoreId === null
            || in_array($requestedStoreId, $visibleStoreIds, true);
        $currentStoreId = $this->pickCurrentStoreId($currentContext, $visibleStoreIds, $requestedAllowed);

        return new DataScopeResult(
            scopes: $scopes,
            visibleStoreIds: $visibleStoreIds,
            requestedStoreId: $requestedStoreId,
            currentStoreId: $currentStoreId,
            franchiseeId: $currentContext->franchiseeId,
            merchantUserId: $currentContext->merchantUserId,
            membershipIdentifier: $currentContext->membershipIdentifier,
            dataScopeVersion: $currentContext->dataScopeVersion,
            requestedStoreAllowed: $requestedAllowed,
            requestedStoreNarrowsOnly: true,
            resolutionSource: $currentContext->resolvedFrom,
            metadata: [
                'module' => 'MerchantDataScope',
                'status' => 'placeholder',
                'supported_scope_modes' => [
                    'single_store',
                    'multi_store',
                    'all_franchisee_stores',
                    'agent_authorized_stores',
                ],
                'front_end_store_id_can_only_narrow_scope' => true,
                'data_scope_version_required_for_cache_invalidation' => true,
            ],
        );
    }

    /**
     * @param array<string, mixed> $context
     * @param list<array<string, mixed>> $legacyAuthRows
     * @param list<array<string, mixed>> $legacyStoreRows
     * @return list<StoreScope>
     */
    private function resolveScopes(
        array $context,
        array $legacyAuthRows,
        array $legacyStoreRows,
        CurrentStoreContext $currentContext
    ): array {
        if (isset($context['store_scopes']) && is_array($context['store_scopes']) && $context['store_scopes'] !== []) {
            return $this->mapInlineScopes($context['store_scopes'], $currentContext);
        }

        if ($legacyAuthRows !== [] || $legacyStoreRows !== []) {
            return $this->legacyStaffStoreMapper->mapLegacyScopeRows(
                $legacyAuthRows,
                $legacyStoreRows,
                [
                    'merchant_user_id' => $currentContext->merchantUserId,
                    'membership_identifier' => $currentContext->membershipIdentifier,
                    'franchisee_id' => $currentContext->franchiseeId,
                ]
            );
        }

        return $this->buildPlaceholderScopes($context, $currentContext);
    }

    /**
     * @param list<mixed> $storeScopes
     * @return list<StoreScope>
     */
    private function mapInlineScopes(array $storeScopes, CurrentStoreContext $currentContext): array
    {
        $scopes = [];

        foreach ($storeScopes as $storeScope) {
            if (! is_array($storeScope)) {
                continue;
            }

            $storeIds = [];
            if (isset($storeScope['store_ids']) && is_array($storeScope['store_ids'])) {
                foreach ($storeScope['store_ids'] as $storeId) {
                    $normalized = $this->readNullableInt($storeId);
                    if ($normalized !== null) {
                        $storeIds[] = $normalized;
                    }
                }
            }

            $singleStoreId = $this->readNullableInt($storeScope['store_id'] ?? null);
            if ($singleStoreId !== null) {
                $storeIds[] = $singleStoreId;
            }

            $storeIds = array_values(array_unique($storeIds));

            $scopes[] = new StoreScope(
                scopeMode: $this->readNullableString($storeScope['scope_mode'] ?? null) ?? 'single_store',
                merchantUserId: $this->readNullableInt($storeScope['merchant_user_id'] ?? null) ?? $currentContext->merchantUserId,
                membershipIdentifier: $this->readNullableString($storeScope['membership_identifier'] ?? null) ?? $currentContext->membershipIdentifier,
                franchiseeId: $this->readNullableInt($storeScope['franchisee_id'] ?? null) ?? $currentContext->franchiseeId,
                storeId: count($storeIds) === 1 ? $storeIds[0] : $singleStoreId,
                storeIds: $storeIds,
                source: $this->readNullableString($storeScope['source'] ?? null) ?? 'inline',
                legacyStaffId: $this->readNullableInt($storeScope['legacy_staff_id'] ?? null),
                legacyAuthStoreId: $this->readNullableInt($storeScope['legacy_auth_store_id'] ?? null),
                metadata: isset($storeScope['metadata']) && is_array($storeScope['metadata'])
                    ? $storeScope['metadata']
                    : [],
            );
        }

        return $scopes;
    }

    /**
     * @param array<string, mixed> $context
     * @return list<StoreScope>
     */
    private function buildPlaceholderScopes(array $context, CurrentStoreContext $currentContext): array
    {
        $scopeMode = $this->readNullableString($context['scope_mode'] ?? null) ?? 'multi_store';
        $placeholderStoreIds = $this->extractStoreIds($context['visible_store_ids'] ?? null);

        if ($placeholderStoreIds === []) {
            $requestedStoreId = $currentContext->requestedStoreId;
            $currentStoreId = $currentContext->currentStoreId;

            if ($requestedStoreId !== null) {
                $placeholderStoreIds = [$requestedStoreId];
            } elseif ($currentStoreId !== null) {
                $placeholderStoreIds = [$currentStoreId];
            } else {
                $placeholderStoreIds = [3001, 3002];
            }
        }

        if ($scopeMode === 'single_store') {
            $placeholderStoreIds = [$placeholderStoreIds[0]];
        }

        if ($scopeMode === 'all_franchisee_stores' && isset($context['franchisee_store_ids'])) {
            $placeholderStoreIds = $this->extractStoreIds($context['franchisee_store_ids']);
        }

        if ($scopeMode === 'agent_authorized_stores' && isset($context['agent_authorized_store_ids'])) {
            $placeholderStoreIds = $this->extractStoreIds($context['agent_authorized_store_ids']);
        }

        return [
            new StoreScope(
                scopeMode: $scopeMode,
                merchantUserId: $currentContext->merchantUserId,
                membershipIdentifier: $currentContext->membershipIdentifier,
                franchiseeId: $currentContext->franchiseeId,
                storeId: count($placeholderStoreIds) === 1 ? $placeholderStoreIds[0] : null,
                storeIds: $placeholderStoreIds,
                source: 'placeholder',
                metadata: [
                    'placeholder' => true,
                    'notes' => [
                        'All merchant store-scoped APIs should depend on MerchantDataScopeService.',
                        'Request store_id can narrow the visible set but cannot expand it.',
                    ],
                ],
            ),
        ];
    }

    /**
     * @param list<StoreScope> $scopes
     * @param array<string, mixed> $context
     * @return list<int>
     */
    private function flattenVisibleStoreIds(array $scopes, array $context): array
    {
        $visibleStoreIds = [];

        foreach ($scopes as $scope) {
            $visibleStoreIds = array_merge(
                $visibleStoreIds,
                $this->scopeStoreIds($scope, $context)
            );
        }

        $visibleStoreIds = array_values(array_unique(array_filter(
            $visibleStoreIds,
            static fn (mixed $storeId): bool => is_int($storeId) && $storeId > 0
        )));
        sort($visibleStoreIds);

        return $visibleStoreIds;
    }

    /**
     * @param array<string, mixed> $context
     * @return list<int>
     */
    private function scopeStoreIds(StoreScope $scope, array $context): array
    {
        return match ($scope->scopeMode) {
            'single_store' => $scope->storeId === null ? [] : [$scope->storeId],
            'multi_store' => $scope->storeIds,
            'all_franchisee_stores' => $scope->storeIds !== []
                ? $scope->storeIds
                : $this->extractStoreIds($context['franchisee_store_ids'] ?? []),
            'agent_authorized_stores' => $scope->storeIds !== []
                ? $scope->storeIds
                : $this->extractStoreIds($context['agent_authorized_store_ids'] ?? []),
            default => $scope->storeIds !== []
                ? $scope->storeIds
                : ($scope->storeId === null ? [] : [$scope->storeId]),
        };
    }

    /**
     * @param array<string, mixed> $context
     */
    private function pickCurrentStoreId(
        CurrentStoreContext $currentContext,
        array $visibleStoreIds,
        bool $requestedAllowed
    ): ?int {
        if ($requestedAllowed && $currentContext->requestedStoreId !== null) {
            return $currentContext->requestedStoreId;
        }

        if ($currentContext->currentStoreId !== null && in_array($currentContext->currentStoreId, $visibleStoreIds, true)) {
            return $currentContext->currentStoreId;
        }

        return $visibleStoreIds[0] ?? null;
    }

    /**
     * @return list<int>
     */
    private function extractStoreIds(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $storeIds = [];

        foreach ($value as $item) {
            $storeId = $this->readNullableInt($item);
            if ($storeId !== null) {
                $storeIds[] = $storeId;
            }
        }

        return array_values(array_unique($storeIds));
    }

    private function readNullableInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }

    private function readPositiveInt(mixed $value, int $default): int
    {
        $resolved = $this->readNullableInt($value);

        return $resolved !== null && $resolved > 0 ? $resolved : $default;
    }

    private function readNullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }
}
