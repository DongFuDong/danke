<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\DTO;

final readonly class StoreScope
{
    /**
     * @param list<int> $storeIds
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $scopeMode,
        public ?int $merchantUserId = null,
        public ?string $membershipIdentifier = null,
        public ?int $franchiseeId = null,
        public ?int $storeId = null,
        public array $storeIds = [],
        public ?string $source = null,
        public ?int $legacyStaffId = null,
        public ?int $legacyAuthStoreId = null,
        public array $metadata = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'scope_mode' => $this->scopeMode,
            'merchant_user_id' => $this->merchantUserId,
            'membership_identifier' => $this->membershipIdentifier,
            'franchisee_id' => $this->franchiseeId,
            'store_id' => $this->storeId,
            'store_ids' => $this->storeIds,
            'source' => $this->source,
            'legacy_staff_id' => $this->legacyStaffId,
            'legacy_auth_store_id' => $this->legacyAuthStoreId,
            'metadata' => $this->metadata,
        ];
    }
}
