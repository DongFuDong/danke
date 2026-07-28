<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Infrastructure\Gateways;

use App\Modules\ThirdParty\Coupon\Domain\Contracts\ThirdPartyCouponGatewayInterface;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponQueryRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponResultDto;
use DateTimeImmutable;

class MeituanCouponGateway implements ThirdPartyCouponGatewayInterface
{
    public function channelCode(): string
    {
        return 'meituan_coupon';
    }

    public function verify(ThirdPartyCouponRequestDto $request): ThirdPartyCouponResultDto
    {
        return $this->placeholderResult(
            requestVoucherCode: $request->voucherCode,
            verifyId: $request->verifyId,
            title: 'Meituan coupon placeholder verify',
        );
    }

    public function consume(ThirdPartyCouponRequestDto $request): ThirdPartyCouponResultDto
    {
        return $this->placeholderResult(
            requestVoucherCode: $request->voucherCode,
            verifyId: $request->verifyId,
            title: 'Meituan coupon placeholder consume',
            status: ThirdPartyCouponResultDto::STATUS_CONSUMED,
        );
    }

    public function query(ThirdPartyCouponQueryRequestDto $request): ThirdPartyCouponResultDto
    {
        return $this->placeholderResult(
            requestVoucherCode: $request->voucherCode,
            verifyId: $request->verifyId,
            title: 'Meituan coupon placeholder query',
            status: ThirdPartyCouponResultDto::STATUS_QUERIED,
        );
    }

    private function placeholderResult(
        string $requestVoucherCode,
        ?string $verifyId,
        string $title,
        string $status = ThirdPartyCouponResultDto::STATUS_PLACEHOLDER,
    ): ThirdPartyCouponResultDto {
        return new ThirdPartyCouponResultDto(
            successful: true,
            status: $status,
            channelType: $this->channelCode(),
            voucherCode: $requestVoucherCode,
            verifyId: $verifyId ?? sprintf('MT-VERIFY-%s', $requestVoucherCode),
            title: $title,
            message: 'Meituan coupon gateway placeholder response.',
            rawPayload: [
                'gateway' => $this->channelCode(),
                'placeholder' => true,
            ],
            occurredAt: new DateTimeImmutable(),
        );
    }
}
