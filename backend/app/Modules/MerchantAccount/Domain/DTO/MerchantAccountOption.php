<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\DTO;

use App\Modules\MerchantAccount\Domain\Enums\MerchantMembershipPositionCode;

final readonly class MerchantAccountOption
{
    public function __construct(
        public string $membershipIdentifier,
        public ?int $franchiseeId,
        public string $franchiseeName,
        public MerchantMembershipPositionCode $positionCode,
        public ?int $defaultStoreId = null,
        public ?int $legacyStaffId = null,
        public int $storeCount = 0,
        public bool $requiresPasswordUpgrade = false,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'membership_identifier' => $this->membershipIdentifier,
            'franchisee_id' => $this->franchiseeId,
            'franchisee_name' => $this->franchiseeName,
            'position_code' => $this->positionCode->value,
            'default_store_id' => $this->defaultStoreId,
            'legacy_staff_id' => $this->legacyStaffId,
            'store_count' => $this->storeCount,
            'requires_password_upgrade' => $this->requiresPasswordUpgrade,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toLegacySummary(): array
    {
        return [
            'com_id' => $this->franchiseeId,
            'com_name' => $this->franchiseeName,
            'store_id' => $this->defaultStoreId,
            'account_type' => $this->positionCode->value,
        ];
    }
}
