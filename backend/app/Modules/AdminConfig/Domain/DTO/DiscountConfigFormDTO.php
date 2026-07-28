<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Domain\DTO;

final readonly class DiscountConfigFormDTO
{
    /**
     * @param array<string, mixed> $scope
     * @param list<array<string, mixed>> $couponRules
     * @param list<array<string, mixed>> $rechargeRules
     * @param array<string, mixed> $meta
     */
    public function __construct(
        public array $scope = [],
        public array $couponRules = [],
        public array $rechargeRules = [],
        public array $meta = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'scope' => $this->scope,
            'coupon_rules' => $this->couponRules,
            'recharge_rules' => $this->rechargeRules,
            'meta' => $this->meta,
        ];
    }
}
