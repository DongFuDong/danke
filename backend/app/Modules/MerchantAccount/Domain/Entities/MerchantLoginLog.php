<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Domain\Entities;

use DateTimeImmutable;

final readonly class MerchantLoginLog
{
    public function __construct(
        public ?int $id,
        public ?int $merchantUserId,
        public ?int $legacyStaffId,
        public string $accountInput,
        public string $loginChannel = 'account_password',
        public ?int $selectedFranchiseeId = null,
        public ?int $selectedStoreId = null,
        public ?string $wechatOpenid = null,
        public bool $successful = false,
        public ?string $failureReason = null,
        public ?string $requestIp = null,
        public ?string $userAgent = null,
        public ?DateTimeImmutable $occurredAt = null,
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
            'legacy_staff_id' => $this->legacyStaffId,
            'account_input' => $this->accountInput,
            'login_channel' => $this->loginChannel,
            'selected_franchisee_id' => $this->selectedFranchiseeId,
            'selected_store_id' => $this->selectedStoreId,
            'wechat_openid' => $this->wechatOpenid,
            'successful' => $this->successful,
            'failure_reason' => $this->failureReason,
            'request_ip' => $this->requestIp,
            'user_agent' => $this->userAgent,
            'occurred_at' => $this->occurredAt?->format(DATE_ATOM),
        ];
    }
}
