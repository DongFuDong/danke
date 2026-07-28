<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\Entities;

use App\Modules\MerchantAccount\Domain\Enums\MerchantUserStatus;
use DateTimeImmutable;

final readonly class MerchantUser
{
    public function __construct(
        public ?int $id,
        public string $displayName,
        public MerchantUserStatus $status,
        public ?int $legacyStaffId = null,
        public ?int $defaultFranchiseeId = null,
        public ?int $defaultStoreId = null,
        public ?string $accountTypeHint = null,
        public ?string $mobile = null,
        public ?DateTimeImmutable $lastLoginAt = null,
        public ?DateTimeImmutable $passwordUpgradedAt = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'display_name' => $this->displayName,
            'status' => $this->status->value,
            'legacy_staff_id' => $this->legacyStaffId,
            'default_franchisee_id' => $this->defaultFranchiseeId,
            'default_store_id' => $this->defaultStoreId,
            'account_type_hint' => $this->accountTypeHint,
            'mobile' => $this->mobile,
            'last_login_at' => $this->lastLoginAt?->format(DATE_ATOM),
            'password_upgraded_at' => $this->passwordUpgradedAt?->format(DATE_ATOM),
        ];
    }
}
