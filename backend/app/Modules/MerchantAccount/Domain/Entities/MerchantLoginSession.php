<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\Entities;

use App\Modules\MerchantAccount\Domain\Enums\MerchantSessionStatus;
use DateTimeImmutable;

final readonly class MerchantLoginSession
{
    public function __construct(
        public ?int $id,
        public ?int $merchantUserId,
        public string $sessionId,
        public ?int $currentFranchiseeId = null,
        public ?int $currentStoreId = null,
        public ?string $membershipIdentifier = null,
        public int $dataScopeVersion = 1,
        public ?string $wechatOpenid = null,
        public ?string $sessionKey = null,
        public MerchantSessionStatus $status = MerchantSessionStatus::ACTIVE,
        public ?DateTimeImmutable $lastUsedAt = null,
        public ?DateTimeImmutable $expiresAt = null,
        public ?DateTimeImmutable $revokedAt = null,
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
            'session_id' => $this->sessionId,
            'current_franchisee_id' => $this->currentFranchiseeId,
            'current_store_id' => $this->currentStoreId,
            'membership_identifier' => $this->membershipIdentifier,
            'data_scope_version' => $this->dataScopeVersion,
            'wechat_openid' => $this->wechatOpenid,
            'session_key' => $this->sessionKey,
            'status' => $this->status->value,
            'last_used_at' => $this->lastUsedAt?->format(DATE_ATOM),
            'expires_at' => $this->expiresAt?->format(DATE_ATOM),
            'revoked_at' => $this->revokedAt?->format(DATE_ATOM),
        ];
    }
}
