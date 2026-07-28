<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\Entities;

use App\Modules\MerchantAccount\Domain\Enums\MerchantIdentityStatus;
use App\Modules\MerchantAccount\Domain\Enums\MerchantIdentityType;
use DateTimeImmutable;

final readonly class MerchantIdentity
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public ?int $id,
        public ?int $merchantUserId,
        public MerchantIdentityType $type,
        public string $identifier,
        public ?string $credentialHash = null,
        public bool $isPrimary = false,
        public MerchantIdentityStatus $status = MerchantIdentityStatus::ACTIVE,
        public ?DateTimeImmutable $boundAt = null,
        public ?DateTimeImmutable $unboundAt = null,
        public array $metadata = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'merchant_user_id' => $this->merchantUserId,
            'identity_type' => $this->type->value,
            'identifier' => $this->identifier,
            'credential_hash' => $this->credentialHash,
            'is_primary' => $this->isPrimary,
            'status' => $this->status->value,
            'bound_at' => $this->boundAt?->format(DATE_ATOM),
            'unbound_at' => $this->unboundAt?->format(DATE_ATOM),
            'metadata' => $this->metadata,
        ];
    }
}
