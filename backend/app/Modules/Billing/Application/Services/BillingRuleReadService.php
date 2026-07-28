<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Domain\Contracts\PriceRuleRepository;
use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\PricingCenter\Application\Services\PriceRuleService;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;
use DateTimeImmutable;

class BillingRuleReadService
{
    public function __construct(
        private readonly PriceRuleRepository $priceRuleRepository,
        private readonly PriceRuleService $priceRuleService,
        private readonly TimeSegmentPriceResolver $timeSegmentPriceResolver,
    ) {
    }

    /**
     * @return array{
     *     rules:list<PriceRule>,
     *     matched_rule:?PriceRule,
     *     segments:list<PriceSegment>,
     *     matched_segments:list<PriceSegment>,
     *     active_segment:?PriceSegment,
     *     active_window:?array{start:DateTimeImmutable,end:DateTimeImmutable},
     *     billing_strategy:?string
     * }
     */
    public function read(BillingContext $context): array
    {
        $rules = $this->priceRuleRepository->findApplicableRules($context);
        $matchedRule = $this->priceRuleService->pickApplicableRule(
            $rules,
            $context->startAt,
            $context->storeId,
            $context->categoryId,
            $context->roomId,
            $context->businessType,
        );

        $ruleIds = array_values(array_filter(array_map(
            static fn (PriceRule $rule): ?int => $rule->id,
            $rules
        )));
        $segments = $this->priceRuleRepository->findSegmentsForRules($ruleIds);
        $matchedSegments = $matchedRule === null
            ? []
            : array_values(array_filter(
                $segments,
                static fn (PriceSegment $segment): bool => $segment->priceRuleId === $matchedRule->id
            ));

        $activeSegmentPayload = $this->timeSegmentPriceResolver->findActiveSegment($context->startAt, $matchedSegments);

        return [
            'rules' => $rules,
            'matched_rule' => $matchedRule,
            'segments' => $segments,
            'matched_segments' => $matchedSegments,
            'active_segment' => $activeSegmentPayload['segment'] ?? null,
            'active_window' => $activeSegmentPayload === null ? null : [
                'start' => $activeSegmentPayload['start'],
                'end' => $activeSegmentPayload['end'],
            ],
            'billing_strategy' => $matchedRule?->billingStrategy
                ?? ($activeSegmentPayload['segment']->priceType ?? null),
        ];
    }
}
