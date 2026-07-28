<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Domain\Contracts\DepositRuleRepository;
use App\Modules\Billing\Domain\Contracts\PackagePriceRepository;
use App\Modules\Billing\Domain\Contracts\PriceRuleRepository;
use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;
use App\Modules\PricingCenter\Application\Services\DepositRuleService;
use App\Modules\PricingCenter\Application\Services\PackagePriceService;
use App\Modules\PricingCenter\Application\Services\PriceRuleService;
use App\Modules\PricingCenter\Domain\Entities\PackagePrice;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;

class BillingRuleResolver
{
    public function __construct(
        private readonly PriceRuleService $priceRuleService,
        private readonly PackagePriceService $packagePriceService,
        private readonly DepositRuleService $depositRuleService,
        private readonly PriceRuleRepository $priceRuleRepository,
        private readonly PackagePriceRepository $packagePriceRepository,
        private readonly DepositRuleRepository $depositRuleRepository,
    ) {
    }

    public function resolveAggregate(BillingContext $context, ?PriceRuleAggregate $aggregate = null): PriceRuleAggregate
    {
        if ($aggregate !== null) {
            return $aggregate;
        }

        $rules = $this->priceRuleRepository->findApplicableRules($context);
        $ruleIds = array_values(array_filter(array_map(
            static fn (PriceRule $rule): ?int => $rule->id,
            $rules
        )));

        return new PriceRuleAggregate(
            rules: $rules,
            segments: $this->priceRuleRepository->findSegmentsForRules($ruleIds),
            packagePrices: $this->packagePriceRepository->findActivePlans($context),
            depositRules: $this->depositRuleRepository->findApplicableRules($context),
        );
    }

    public function resolveRule(BillingContext $context, PriceRuleAggregate $aggregate): ?PriceRule
    {
        return $this->priceRuleService->pickApplicableRule(
            $aggregate->rules,
            $context->startAt,
            $context->storeId,
            $context->categoryId,
            $context->roomId,
            $context->businessType,
        );
    }

    public function resolvePackage(BillingContext $context, PriceRuleAggregate $aggregate): ?PackagePrice
    {
        if ($context->selectedPackageId !== null) {
            return $this->packagePriceService->findActivePlanById(
                $aggregate->packagePrices,
                $context->selectedPackageId,
                $context->startAt,
            );
        }

        if (! ($context->metadata['auto_pick_package'] ?? false)) {
            return null;
        }

        $plans = $this->packagePriceService->listActivePlans(
            $aggregate->packagePrices,
            $context->startAt,
            $context->storeId,
            $context->categoryId,
            $context->roomId,
            $context->businessType,
        );

        return $plans[0] ?? null;
    }

    /**
     * @param list<int> $selectedPackageIds
     * @return array{deposit_amount:string, deposit_mode:string, matched_waiver_duration_minutes:?int}
     */
    public function resolveDeposit(BillingContext $context, PriceRuleAggregate $aggregate, array $selectedPackageIds = []): array
    {
        return $this->depositRuleService->resolve(
            $aggregate->depositRules,
            $context->durationSeconds() > 0 ? (int) ceil($context->durationSeconds() / 60) : 0,
            $context->startAt,
            $context->storeId,
            $context->categoryId,
            $context->roomId,
            $context->businessType,
            $selectedPackageIds,
            $context->waivedByMemberCard,
        );
    }
}
