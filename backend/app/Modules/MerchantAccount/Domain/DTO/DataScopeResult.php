<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\DTO;

final readonly class DataScopeResult
{
    /**
     * @param list<StoreScope> $scopes
     * @param list<int> $visibleStoreIds
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public array $scopes,
        public array $visibleStoreIds,
        public ?int $requestedStoreId = null,
        public ?int $currentStoreId = null,
        public ?int $franchiseeId = null,
        public ?int $merchantUserId = null,
        public ?string $membershipIdentifier = null,
        public int $dataScopeVersion = 1,
        public bool $requestedStoreAllowed = true,
        public bool $requestedStoreNarrowsOnly = true,
        public ?string $resolutionSource = null,
        public array $metadata = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'scopes' => array_map(
                static fn (StoreScope $scope): array => $scope->toArray(),
                $this->scopes
            ),
            'visible_store_ids' => $this->visibleStoreIds,
            'requested_store_id' => $this->requestedStoreId,
            'current_store_id' => $this->currentStoreId,
            'franchisee_id' => $this->franchiseeId,
            'merchant_user_id' => $this->merchantUserId,
            'membership_identifier' => $this->membershipIdentifier,
            'data_scope_version' => $this->dataScopeVersion,
            'requested_store_allowed' => $this->requestedStoreAllowed,
            'requested_store_narrows_only' => $this->requestedStoreNarrowsOnly,
            'resolution_source' => $this->resolutionSource,
            'metadata' => $this->metadata,
        ];
    }
}
