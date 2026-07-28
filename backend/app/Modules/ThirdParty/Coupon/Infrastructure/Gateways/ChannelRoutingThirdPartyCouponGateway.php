<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Infrastructure\Gateways;

use App\Modules\ThirdParty\Coupon\Domain\Contracts\ThirdPartyCouponGatewayInterface;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponQueryRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponResultDto;
use InvalidArgumentException;

class ChannelRoutingThirdPartyCouponGateway implements ThirdPartyCouponGatewayInterface
{
    /**
     * @param iterable<ThirdPartyCouponGatewayInterface> $gateways
     */
    public function __construct(
        private readonly iterable $gateways,
    ) {
    }

    public function channelCode(): string
    {
        return 'third_party_coupon_router';
    }

    public function verify(ThirdPartyCouponRequestDto $request): ThirdPartyCouponResultDto
    {
        return $this->resolveGateway($request->channelType)->verify($request);
    }

    public function consume(ThirdPartyCouponRequestDto $request): ThirdPartyCouponResultDto
    {
        return $this->resolveGateway($request->channelType)->consume($request);
    }

    public function query(ThirdPartyCouponQueryRequestDto $request): ThirdPartyCouponResultDto
    {
        return $this->resolveGateway($request->channelType)->query($request);
    }

    private function resolveGateway(string $channelType): ThirdPartyCouponGatewayInterface
    {
        foreach ($this->gateways as $gateway) {
            if ($gateway->channelCode() === $channelType) {
                return $gateway;
            }
        }

        throw new InvalidArgumentException(sprintf(
            'Unsupported third-party coupon channel "%s".',
            $channelType,
        ));
    }
}
