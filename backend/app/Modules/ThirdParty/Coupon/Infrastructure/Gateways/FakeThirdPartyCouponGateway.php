<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Infrastructure\Gateways;

use App\Modules\ThirdParty\Coupon\Domain\Contracts\ThirdPartyCouponGatewayInterface;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponQueryRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponResultDto;
use DateTimeImmutable;

class FakeThirdPartyCouponGateway implements ThirdPartyCouponGatewayInterface
{
    public function channelCode(): string
    {
        return 'fake_third_party_coupon';
    }

    public function verify(ThirdPartyCouponRequestDto $request): ThirdPartyCouponResultDto
    {
        return new ThirdPartyCouponResultDto(
            successful: true,
            status: ThirdPartyCouponResultDto::STATUS_VERIFIED,
            channelType: $request->channelType,
            voucherCode: $request->voucherCode,
            verifyId: $request->verifyId ?? sprintf('VERIFY-%s', $request->voucherCode),
            title: 'Fake third-party coupon verify',
            amount: $request->amount ?? '0.00',
            message: 'Fake third-party coupon verify passed.',
            rawPayload: [
                'mode' => 'fake',
                'action' => 'verify',
                'request_no' => $request->requestNo,
            ],
            occurredAt: new DateTimeImmutable(),
        );
    }

    public function consume(ThirdPartyCouponRequestDto $request): ThirdPartyCouponResultDto
    {
        return new ThirdPartyCouponResultDto(
            successful: true,
            status: ThirdPartyCouponResultDto::STATUS_CONSUMED,
            channelType: $request->channelType,
            voucherCode: $request->voucherCode,
            verifyId: $request->verifyId ?? sprintf('VERIFY-%s', $request->voucherCode),
            title: 'Fake third-party coupon consume',
            amount: $request->amount ?? '0.00',
            message: 'Fake third-party coupon consumed.',
            rawPayload: [
                'mode' => 'fake',
                'action' => 'consume',
                'request_no' => $request->requestNo,
            ],
            occurredAt: new DateTimeImmutable(),
        );
    }

    public function query(ThirdPartyCouponQueryRequestDto $request): ThirdPartyCouponResultDto
    {
        return new ThirdPartyCouponResultDto(
            successful: true,
            status: ThirdPartyCouponResultDto::STATUS_QUERIED,
            channelType: $request->channelType,
            voucherCode: $request->voucherCode,
            verifyId: $request->verifyId ?? sprintf('VERIFY-%s', $request->voucherCode),
            title: 'Fake third-party coupon query',
            message: 'Fake third-party coupon queried.',
            rawPayload: [
                'mode' => 'fake',
                'action' => 'query',
                'request_no' => $request->requestNo,
            ],
            occurredAt: new DateTimeImmutable(),
        );
    }
}
