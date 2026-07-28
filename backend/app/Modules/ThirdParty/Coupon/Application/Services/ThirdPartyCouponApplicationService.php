<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Application\Services;

class ThirdPartyCouponApplicationService
{
    public function overview(): array
    {
        return [
            'module' => 'ThirdPartyCoupon',
            'status' => 'placeholder',
            'message' => 'Third-party coupon gateway skeleton is ready.',
            'future_scope' => [
                'verify',
                'consume',
                'query',
                'benefit_grant_event',
            ],
            'boundary_rule' => 'Business code must call ThirdPartyCouponService instead of direct Meituan or Douyin SDK consume methods.',
        ];
    }
}
