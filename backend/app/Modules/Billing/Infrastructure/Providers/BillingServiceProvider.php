<?php

declare(strict_types=1);

namespace App\Modules\Billing\Infrastructure\Providers;

use App\Modules\Billing\Application\Adapters\LegacyPriceContentAdapter;
use App\Modules\Billing\Application\Adapters\LegacyPricingPreviewAssembler;
use App\Modules\Billing\Application\Adapters\LegacyWashPriceAdapter;
use App\Modules\Billing\Application\Adapters\LegacyBillingSnapshotConverter;
use App\Modules\Billing\Application\Assemblers\OrderAmountSnapshotAssembler;
use App\Modules\Billing\Application\Services\BillingAnomalyDetector;
use App\Modules\Billing\Application\Services\BillingApplicationService;
use App\Modules\Billing\Application\Services\BillingAuditExplanationService;
use App\Modules\Billing\Application\Services\BillingCalculator;
use App\Modules\Billing\Application\Services\BillingCenter;
use App\Modules\Billing\Application\Services\BillingEngine;
use App\Modules\Billing\Application\Services\BillingMonetaryBreakdownService;
use App\Modules\Billing\Application\Services\BillingPrecisionPolicy;
use App\Modules\Billing\Application\Services\BillingReplayService;
use App\Modules\Billing\Application\Services\BillingRuleResolver;
use App\Modules\Billing\Application\Services\BillingRuleReadService;
use App\Modules\Billing\Application\Services\BillingSnapshotService;
use App\Modules\Billing\Application\Services\BillingTimelineBuilder;
use App\Modules\Billing\Application\Services\CrossDayTimeSliceExpander;
use App\Modules\Billing\Application\Services\DefaultAgentProfitSharingStrategy;
use App\Modules\Billing\Application\Services\DefaultPlatformCommissionStrategy;
use App\Modules\Billing\Application\Services\DefaultStoreRevenueStrategy;
use App\Modules\Billing\Application\Services\EngineRefundAmountCalculator;
use App\Modules\Billing\Application\Services\HistoricalOrderRecalculationService;
use App\Modules\Billing\Application\Services\MonetaryBreakdownAssembler;
use App\Modules\Billing\Application\Services\OrderAmountSnapshotPersistenceService;
use App\Modules\Billing\Application\Services\PaymentCompositionAdapter;
use App\Modules\Billing\Application\Services\ProfitSharingCalculator;
use App\Modules\Billing\Application\Services\QuoteService;
use App\Modules\Billing\Application\Services\RefundAmountCalculator;
use App\Modules\Billing\Application\Services\RefundSceneRegistry;
use App\Modules\Billing\Application\Services\RefundSettlementAdjustmentFlow;
use App\Modules\Billing\Application\Services\RenewalAmountCalculator;
use App\Modules\Billing\Application\Services\SettlementBasisCalculator;
use App\Modules\Billing\Application\Services\SettlementReversalGenerator;
use App\Modules\Billing\Application\Services\TimeSegmentPriceResolver;
use App\Modules\Billing\Application\Strategies\BillingStrategyInterface;
use App\Modules\Billing\Application\Strategies\BookingCreateBillingStrategy;
use App\Modules\Billing\Application\Strategies\BookingPreviewBillingStrategy;
use App\Modules\Billing\Application\Strategies\OrderFinishSettlementStrategy;
use App\Modules\Billing\Application\Strategies\OrderRenewBillingStrategy;
use App\Modules\Billing\Application\Strategies\RefundPreviewBillingStrategy;
use App\Modules\Billing\Application\Strategies\StartOrderBillingStrategy;
use App\Modules\Billing\Application\Support\AmountRoundingStrategy;
use App\Modules\Billing\Application\Support\MinimumBillingUnit;
use App\Modules\Billing\Domain\Contracts\DepositRuleRepository;
use App\Modules\Billing\Domain\Contracts\AgentProfitSharingStrategyInterface;
use App\Modules\Billing\Domain\Contracts\PackagePriceRepository;
use App\Modules\Billing\Domain\Contracts\PlatformCommissionStrategyInterface;
use App\Modules\Billing\Domain\Contracts\PriceRuleRepository;
use App\Modules\Billing\Domain\Contracts\RefundAmountCalculatorInterface;
use App\Modules\Billing\Domain\Contracts\StoreRevenueStrategyInterface;
use App\Modules\Billing\Infrastructure\Repositories\InMemoryDepositRuleRepository;
use App\Modules\Billing\Infrastructure\Repositories\InMemoryPackagePriceRepository;
use App\Modules\Billing\Infrastructure\Repositories\EloquentPriceRuleRepository;
use App\Modules\Billing\Infrastructure\Repositories\InMemoryPriceRuleRepository;
use App\Modules\PricingCenter\Application\Services\DepositRuleService;
use App\Modules\PricingCenter\Application\Services\PackagePriceService;
use App\Modules\PricingCenter\Application\Services\PriceRuleService;
use Illuminate\Support\ServiceProvider;

class BillingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PriceRuleRepository::class, EloquentPriceRuleRepository::class);
        $this->app->bind(PackagePriceRepository::class, InMemoryPackagePriceRepository::class);
        $this->app->bind(DepositRuleRepository::class, InMemoryDepositRuleRepository::class);
        $this->app->bind(RefundAmountCalculatorInterface::class, RefundAmountCalculator::class);
        $this->app->bind(PlatformCommissionStrategyInterface::class, DefaultPlatformCommissionStrategy::class);
        $this->app->bind(AgentProfitSharingStrategyInterface::class, DefaultAgentProfitSharingStrategy::class);
        $this->app->bind(StoreRevenueStrategyInterface::class, DefaultStoreRevenueStrategy::class);

        $this->app->singleton(MinimumBillingUnit::class);
        $this->app->singleton(AmountRoundingStrategy::class);
        $this->app->singleton(BillingPrecisionPolicy::class);
        $this->app->singleton(TimeSegmentPriceResolver::class);
        $this->app->singleton(CrossDayTimeSliceExpander::class);
        $this->app->singleton(BillingTimelineBuilder::class);
        $this->app->singleton(PriceRuleService::class);
        $this->app->singleton(PackagePriceService::class);
        $this->app->singleton(DepositRuleService::class);

        $this->app->singleton(BillingRuleResolver::class, function ($app): BillingRuleResolver {
            return new BillingRuleResolver(
                priceRuleService: $app->make(PriceRuleService::class),
                packagePriceService: $app->make(PackagePriceService::class),
                depositRuleService: $app->make(DepositRuleService::class),
                priceRuleRepository: $app->make(PriceRuleRepository::class),
                packagePriceRepository: $app->make(PackagePriceRepository::class),
                depositRuleRepository: $app->make(DepositRuleRepository::class),
            );
        });
        $this->app->singleton(BillingRuleReadService::class, function ($app): BillingRuleReadService {
            return new BillingRuleReadService(
                priceRuleRepository: $app->make(PriceRuleRepository::class),
                priceRuleService: $app->make(PriceRuleService::class),
                timeSegmentPriceResolver: $app->make(TimeSegmentPriceResolver::class),
            );
        });

        $this->app->singleton(BillingEngine::class);
        $this->app->singleton(StartOrderBillingStrategy::class);
        $this->app->singleton(BookingPreviewBillingStrategy::class);
        $this->app->singleton(BookingCreateBillingStrategy::class);
        $this->app->singleton(OrderRenewBillingStrategy::class);
        $this->app->singleton(OrderFinishSettlementStrategy::class);
        $this->app->singleton(RefundPreviewBillingStrategy::class);
        $this->app->singleton(LegacyWashPriceAdapter::class);
        $this->app->singleton(LegacyPriceContentAdapter::class);
        $this->app->singleton(LegacyPricingPreviewAssembler::class);
        $this->app->singleton(LegacyBillingSnapshotConverter::class);
        $this->app->singleton(OrderAmountSnapshotAssembler::class);
        $this->app->singleton(OrderAmountSnapshotPersistenceService::class);
        $this->app->singleton(BillingSnapshotService::class);
        $this->app->singleton(BillingReplayService::class, function ($app): BillingReplayService {
            return new BillingReplayService(
                billingCenter: $app->make(BillingCenter::class),
                billingSnapshotService: $app->make(BillingSnapshotService::class),
            );
        });
        $this->app->singleton(BillingAuditExplanationService::class);
        $this->app->singleton(BillingAnomalyDetector::class);
        $this->app->singleton(RenewalAmountCalculator::class);
        $this->app->singleton(RefundAmountCalculator::class);
        $this->app->singleton(SettlementBasisCalculator::class);
        $this->app->singleton(MonetaryBreakdownAssembler::class);
        $this->app->singleton(PaymentCompositionAdapter::class);
        $this->app->singleton(RefundSettlementAdjustmentFlow::class);
        $this->app->singleton(RefundSceneRegistry::class);
        $this->app->singleton(SettlementReversalGenerator::class);
        $this->app->singleton(BillingMonetaryBreakdownService::class);
        $this->app->singleton(QuoteService::class);
        $this->app->singleton(HistoricalOrderRecalculationService::class);
        $this->app->singleton(DefaultPlatformCommissionStrategy::class);
        $this->app->singleton(DefaultAgentProfitSharingStrategy::class);
        $this->app->singleton(DefaultStoreRevenueStrategy::class);
        $this->app->singleton(ProfitSharingCalculator::class, function ($app): ProfitSharingCalculator {
            return new ProfitSharingCalculator(
                platformCommissionStrategy: $app->make(PlatformCommissionStrategyInterface::class),
                agentProfitSharingStrategy: $app->make(AgentProfitSharingStrategyInterface::class),
                storeRevenueStrategy: $app->make(StoreRevenueStrategyInterface::class),
            );
        });

        $this->app->singleton(BillingCenter::class, function ($app): BillingCenter {
            return new BillingCenter(
                billingEngine: $app->make(BillingEngine::class),
                billingRuleResolver: $app->make(BillingRuleResolver::class),
                strategies: [
                    $app->make(StartOrderBillingStrategy::class),
                    $app->make(BookingPreviewBillingStrategy::class),
                    $app->make(BookingCreateBillingStrategy::class),
                    $app->make(OrderRenewBillingStrategy::class),
                    $app->make(OrderFinishSettlementStrategy::class),
                    $app->make(RefundPreviewBillingStrategy::class),
                ],
            );
        });

        $this->app->singleton(BillingApplicationService::class, function ($app): BillingApplicationService {
            return new BillingApplicationService(
                billingCenter: $app->make(BillingCenter::class),
                orderAmountSnapshotAssembler: $app->make(OrderAmountSnapshotAssembler::class),
                quoteService: null,
                billingSnapshotService: $app->make(BillingSnapshotService::class),
                billingReplayService: $app->make(BillingReplayService::class),
                billingAuditExplanationService: $app->make(BillingAuditExplanationService::class),
                billingAnomalyDetector: $app->make(BillingAnomalyDetector::class),
                legacyBillingSnapshotConverter: $app->make(LegacyBillingSnapshotConverter::class),
            );
        });
        $this->app->singleton(BillingCalculator::class, function ($app): BillingCalculator {
            return new BillingCalculator(
                billingApplicationService: $app->make(BillingApplicationService::class),
                orderAmountSnapshotPersistenceService: $app->make(OrderAmountSnapshotPersistenceService::class),
            );
        });
    }
}
