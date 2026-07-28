<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\DTO;

final readonly class MerchantLoginRequest
{
    public function __construct(
        public string $account,
        public string $password,
        public ?string $membershipIdentifier = null,
        public ?int $franchiseeId = null,
        public ?int $storeId = null,
        public ?string $wechatCode = null,
        public ?string $clientIp = null,
        public ?string $userAgent = null,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            account: isset($payload['account']) ? trim((string) $payload['account']) : '',
            password: isset($payload['password']) ? (string) $payload['password'] : '',
            membershipIdentifier: isset($payload['membership_id'])
                ? (string) $payload['membership_id']
                : (isset($payload['membership_identifier']) ? (string) $payload['membership_identifier'] : null),
            franchiseeId: isset($payload['franchisee_id']) && is_numeric((string) $payload['franchisee_id'])
                ? (int) $payload['franchisee_id']
                : null,
            storeId: isset($payload['store_id']) && is_numeric((string) $payload['store_id'])
                ? (int) $payload['store_id']
                : null,
            wechatCode: isset($payload['wechat_code']) ? (string) $payload['wechat_code'] : null,
            clientIp: isset($payload['client_ip']) ? (string) $payload['client_ip'] : null,
            userAgent: isset($payload['user_agent']) ? (string) $payload['user_agent'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'account' => $this->account,
            'membership_identifier' => $this->membershipIdentifier,
            'franchisee_id' => $this->franchiseeId,
            'store_id' => $this->storeId,
            'wechat_code' => $this->wechatCode,
            'client_ip' => $this->clientIp,
            'user_agent' => $this->userAgent,
        ];
    }
}
