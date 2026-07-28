<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Application\Listeners;

use App\Modules\Benefit\Application\Services\BenefitGrantService;
use App\Modules\ThirdParty\Coupon\Domain\Events\ThirdPartyCouponConsumed;

class DispatchBenefitGrantForThirdPartyCouponListener
{
    public function __construct(
        private readonly BenefitGrantService $benefitGrantService,
    ) {
    }

    public function handle(ThirdPartyCouponConsumed $event): void
    {
        $this->benefitGrantService->grantFromThirdPartyCoupon($event);
    }
}
