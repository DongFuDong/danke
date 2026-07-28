<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\DTO;

final readonly class MerchantLoginResult
{
    /**
     * @param list<MerchantAccountOption> $accountOptions
     * @param array<string, mixed> $legacy
     */
    public function __construct(
        public string $accessToken,
        public string $sessionId,
        public ?int $merchantUserId,
        public ?string $membershipIdentifier = null,
        public ?int $franchiseeId = null,
        public ?int $currentStoreId = null,
        public int $dataScopeVersion = 1,
        public bool $requiresWechatBind = false,
        public bool $requiresPasswordUpgrade = false,
        public ?string $positionCode = null,
        public array $accountOptions = [],
        public array $legacy = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'access_token' => $this->accessToken,
            'session_id' => $this->sessionId,
            'merchant_user_id' => $this->merchantUserId,
            'membership_identifier' => $this->membershipIdentifier,
            'franchisee_id' => $this->franchiseeId,
            'current_store_id' => $this->currentStoreId,
            'data_scope_version' => $this->dataScopeVersion,
            'requires_wechat_bind' => $this->requiresWechatBind,
            'requires_password_upgrade' => $this->requiresPasswordUpgrade,
            'position_code' => $this->positionCode,
            'account_options' => array_map(
                static fn (MerchantAccountOption $option): array => $option->toArray(),
                $this->accountOptions
            ),
            'legacy' => $this->legacy,
        ];
    }
}
