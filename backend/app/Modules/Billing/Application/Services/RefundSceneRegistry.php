<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Application\RefundScenes\AfterSalePartialRefundStrategy;
use App\Modules\Billing\Application\RefundScenes\CancelRefundStrategy;
use App\Modules\Billing\Application\RefundScenes\InUseAbnormalRefundStrategy;
use App\Modules\Billing\Application\RefundScenes\MemberCardRefundStrategy;
use App\Modules\Billing\Application\RefundScenes\MerchandiseRefundStrategy;
use App\Modules\Billing\Application\RefundScenes\RechargeRefundStrategy;
use App\Modules\Billing\Application\RefundScenes\RenewalRefundStrategy;
use App\Modules\Billing\Application\RefundScenes\ThirdPartyVoucherCompensationStrategy;
use App\Modules\Billing\Domain\Contracts\RefundSceneStrategyInterface;

class RefundSceneRegistry
{
    /**
     * @param list<RefundSceneStrategyInterface>|null $strategies
     */
    public function __construct(
        private readonly ?array $strategies = null,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        return array_map(
            static fn (RefundSceneStrategyInterface $strategy): array => $strategy->describe(),
            $this->strategies()
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function describe(string $sceneCode, array $context = []): array
    {
        foreach ($this->strategies() as $strategy) {
            if ($strategy->sceneCode() === $sceneCode) {
                return $strategy->describe($context);
            }
        }

        return [
            'scene' => $sceneCode,
            'status' => 'unknown_scene',
            'notes' => ['Refund scene registry skeleton is ready for future scene expansion.'],
        ];
    }

    /**
     * @return list<RefundSceneStrategyInterface>
     */
    private function strategies(): array
    {
        return $this->strategies ?? [
            new CancelRefundStrategy(),
            new InUseAbnormalRefundStrategy(),
            new AfterSalePartialRefundStrategy(),
            new RenewalRefundStrategy(),
            new RechargeRefundStrategy(),
            new MemberCardRefundStrategy(),
            new MerchandiseRefundStrategy(),
            new ThirdPartyVoucherCompensationStrategy(),
        ];
    }
}
