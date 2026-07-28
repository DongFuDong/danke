<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Domain\Contracts;

use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponLogDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponResultDto;
use App\Modules\ThirdParty\Coupon\Domain\Enums\ThirdPartyCouponActionType;

interface ThirdPartyCouponLogRepositoryInterface
{
    public function create(ThirdPartyCouponLogDto $log): ThirdPartyCouponLogDto;

    public function findSuccessfulAction(
        string $channelType,
        string $voucherCode,
        ?string $verifyId,
        ThirdPartyCouponActionType $actionType,
    ): ?ThirdPartyCouponResultDto;
}
