<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Application\Strategies\BillingStrategyInterface;
use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\Billing\Domain\Objects\BillingResult;
use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;
use RuntimeException;

class BillingCenter
{
    /**
     * @param list<BillingStrategyInterface> $strategies
     */
    public function __construct(
        private readonly BillingEngine $billingEngine,
        private readonly BillingRuleResolver $billingRuleResolver,
        private readonly array $strategies,
    ) {
    }

    public function calculate(BillingContext $context, ?PriceRuleAggregate $aggregate = null): BillingResult
    {
        $resolvedAggregate = $this->billingRuleResolver->resolveAggregate($context, $aggregate);
        $strategy = $this->strategyFor($context->scenario);

        return $strategy->calculate($context, $resolvedAggregate, $this->billingEngine);
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        return [
            'module' => 'Billing',
            'status' => 'ready',
            'message' => 'Billing center skeleton is ready for order start, renew, settlement, refund preview, and legacy pricing compatibility.',
            'strategies' => array_map(
                static fn (BillingStrategyInterface $strategy): string => $strategy->scenario(),
                $this->strategies
            ),
        ];
    }

    private function strategyFor(string $scenario): BillingStrategyInterface
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->scenario() === $scenario) {
                return $strategy;
            }
        }

        throw new RuntimeException(sprintf('Unsupported billing scenario: %s', $scenario));
    }
}
