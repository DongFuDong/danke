<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\DTO;

final readonly class CurrentStoreContext
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public ?int $merchantUserId = null,
        public ?string $membershipIdentifier = null,
        public ?int $franchiseeId = null,
        public ?int $currentStoreId = null,
        public ?int $requestedStoreId = null,
        public int $dataScopeVersion = 1,
        public string $resolvedFrom = 'request',
        public array $metadata = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'merchant_user_id' => $this->merchantUserId,
            'membership_identifier' => $this->membershipIdentifier,
            'franchisee_id' => $this->franchiseeId,
            'current_store_id' => $this->currentStoreId,
            'requested_store_id' => $this->requestedStoreId,
            'data_scope_version' => $this->dataScopeVersion,
            'resolved_from' => $this->resolvedFrom,
            'metadata' => $this->metadata,
        ];
    }
}
