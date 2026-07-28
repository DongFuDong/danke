<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Domain\Contracts;

use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponQueryRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponResultDto;

interface ThirdPartyCouponGatewayInterface
{
    public function channelCode(): string;

    public function verify(ThirdPartyCouponRequestDto $request): ThirdPartyCouponResultDto;

    public function consume(ThirdPartyCouponRequestDto $request): ThirdPartyCouponResultDto;

    public function query(ThirdPartyCouponQueryRequestDto $request): ThirdPartyCouponResultDto;
}
