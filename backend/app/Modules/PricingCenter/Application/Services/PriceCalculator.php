<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Application\Services;

use App\Modules\PricingCenter\Domain\Entities\BusinessHourWindow;
use App\Modules\PricingCenter\Domain\Entities\DepositRule;
use App\Modules\PricingCenter\Domain\Entities\PackagePrice;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;
use App\Modules\PricingCenter\Domain\Entities\SpecialDayPrice;
use DateInterval;
use DateTimeImmutable;
use RuntimeException;

class PriceCalculator
{
    public function __construct(
        private readonly ?PriceRuleService $priceRuleService = null,
        private readonly ?DepositRuleService $depositRuleService = null,
        private readonly ?PackagePriceService $packagePriceService = null,
        private readonly ?SpecialDayPriceService $specialDayPriceService = null,
        private readonly ?BusinessHourService $businessHourService = null,
    ) {
    }

    public function entryName(): string
    {
        return self::class;
    }

    /**
     * Price calculation entry must stay centralized here.
     *
     * @param list<PriceRule> $priceRules
     * @param list<PriceSegment> $segments
     * @param list<DepositRule> $depositRules
     * @param list<PackagePrice> $packagePrices
     * @param list<SpecialDayPrice> $specialDayPrices
     * @param list<BusinessHourWindow> $businessHours
     * @return array<string, mixed>
     */
    public function preview(
        DateTimeImmutable $startAt,
        int $durationMinutes,
        array $priceRules,
        array $segments,
        array $depositRules = [],
        array $packagePrices = [],
        array $specialDayPrices = [],
        array $businessHours = [],
        ?int $selectedPackageId = null,
        ?int $storeId = null,
        ?int $categoryId = null,
        ?int $roomId = null,
        string $businessType = 'general',
    ): array {
        $endAt = $startAt->add(new DateInterval(sprintf('PT%dM', $durationMinutes)));
        $rule = $this->ruleService()->pickApplicableRule(
            $priceRules,
            $startAt,
            $storeId,
            $categoryId,
            $roomId,
            $businessType
        );

        if ($rule === null) {
            throw new RuntimeException('No applicable price rule found.');
        }

        $ruleSegments = array_values(array_filter(
            $segments,
            static fn (PriceSegment $segment): bool => $segment->priceRuleId === $rule->id
        ));

        $specialDay = $this->specialDayService()->match(
            $specialDayPrices,
            $startAt,
            $storeId,
            $categoryId,
            $roomId,
            $businessType
        );

        $activePackage = null;
        $baseAmount = '0.00';
        if ($selectedPackageId !== null) {
            $activePackage = $this->packageService()->findActivePlanById(
                $packagePrices,
                $selectedPackageId,
                $startAt
            );
        }

        if ($activePackage !== null) {
            $baseAmount = $this->formatMoney((float) $activePackage->salePrice);
        } else {
            $baseAmount = $this->formatMoney(
                $this->calculateUsageAmount($startAt, $durationMinutes, $ruleSegments)
            );
        }

        $startSegment = $this->findActiveSegment($startAt, $ruleSegments)['segment'] ?? null;
        if ($startSegment === null) {
            throw new RuntimeException('No active segment found for preview start time.');
        }

        $minimumCharge = max(
            (float) $baseAmount,
            (float) $startSegment->minimumChargeAmount
        );

        $depositResult = $this->depositService()->resolve(
            $depositRules,
            $durationMinutes,
            $startAt,
            $storeId,
            $categoryId,
            $roomId,
            $businessType,
            $activePackage !== null && $activePackage->id !== null ? [$activePackage->id] : [],
        );

        $waiverQuotes = [];
        foreach ($startSegment->waiverDurationMinutes as $waiverDurationMinutes) {
            $waiverQuotes[$waiverDurationMinutes] = $this->formatMoney(
                $this->calculateUsageAmount($startAt, $waiverDurationMinutes, $ruleSegments)
            );
        }

        return [
            'calculator_entry' => $this->entryName(),
            'price_rule_id' => $rule->id,
            'scope_type' => $rule->scopeType,
            'version' => $rule->version,
            'effective_from' => $rule->effectiveFrom?->format(DATE_ATOM),
            'effective_to' => $rule->effectiveTo?->format(DATE_ATOM),
            'business_hours_open' => $this->businessHourService()->isWithinBusinessHours($startAt, $endAt, $businessHours, $businessType),
            'package_price_id' => $activePackage?->id,
            'special_day_rule_id' => $specialDay?->id,
            'duration_minutes' => $durationMinutes,
            'base_amount' => $baseAmount,
            'minimum_charge_amount' => $this->formatMoney($minimumCharge),
            'final_amount' => $this->formatMoney($minimumCharge),
            'deposit' => $depositResult,
            'waiver_quotes' => $waiverQuotes,
            'matched_segment_id' => $startSegment->id,
        ];
    }

    /**
     * @param list<PriceSegment> $segments
     */
    public function calculateUsageAmount(
        DateTimeImmutable $startAt,
        int $durationMinutes,
        array $segments,
    ): float {
        $remainingSeconds = $durationMinutes * 60;
        $cursor = $startAt;
        $total = 0.0;

        while ($remainingSeconds > 0) {
            $activeSegment = $this->findActiveSegment($cursor, $segments);
            if ($activeSegment === null) {
                throw new RuntimeException('Missing active segment for requested time range.');
            }

            $sliceSeconds = min(
                $remainingSeconds,
                $activeSegment['end']->getTimestamp() - $cursor->getTimestamp()
            );

            $hourlyPrice = (float) $activeSegment['segment']->hourlyPrice;
            $total += ($sliceSeconds / 3600) * $hourlyPrice;

            $cursor = $cursor->add(new DateInterval(sprintf('PT%dS', $sliceSeconds)));
            $remainingSeconds -= $sliceSeconds;
        }

        return round($total, 2);
    }

    /**
     * @param list<PriceSegment> $segments
     * @return array{segment: PriceSegment, start: DateTimeImmutable, end: DateTimeImmutable}|null
     */
    public function findActiveSegment(DateTimeImmutable $moment, array $segments): ?array
    {
        usort($segments, fn (PriceSegment $left, PriceSegment $right): int => $left->sortOrder <=> $right->sortOrder);

        foreach ($segments as $segment) {
            if (! $segment->enabled) {
                continue;
            }

            foreach ([$moment->sub(new DateInterval('P1D')), $moment] as $anchorDay) {
                if (! $this->matchesWeekday($segment, $anchorDay)) {
                    continue;
                }

                [$windowStart, $windowEnd] = $this->buildWindowOccurrence(
                    $anchorDay,
                    $segment->startTime,
                    $segment->endTime,
                    $segment->startTime > $segment->endTime
                );

                if ($segment->startTime === $segment->endTime) {
                    $windowEnd = $windowStart->add(new DateInterval('P1D'));
                }

                if ($moment >= $windowStart && $moment < $windowEnd) {
                    return [
                        'segment' => $segment,
                        'start' => $windowStart,
                        'end' => $windowEnd,
                    ];
                }
            }
        }

        return null;
    }

    private function matchesWeekday(PriceSegment $segment, DateTimeImmutable $anchorDay): bool
    {
        if ($segment->weekday === null) {
            return true;
        }

        return (int) $anchorDay->format('N') === $segment->weekday;
    }

    /**
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
     */
    private function buildWindowOccurrence(
        DateTimeImmutable $anchorDay,
        string $startTime,
        string $endTime,
        bool $crossDay,
    ): array {
        $day = $anchorDay->format('Y-m-d');
        $windowStart = new DateTimeImmutable(sprintf('%s %s', $day, $startTime));
        $windowEnd = new DateTimeImmutable(sprintf('%s %s', $day, $endTime));

        if ($startTime === $endTime) {
            $windowEnd = $windowStart->add(new DateInterval('P1D'));
        } elseif ($crossDay || $startTime > $endTime) {
            $windowEnd = $windowEnd->add(new DateInterval('P1D'));
        }

        return [$windowStart, $windowEnd];
    }

    private function ruleService(): PriceRuleService
    {
        return $this->priceRuleService ?? new PriceRuleService();
    }

    private function depositService(): DepositRuleService
    {
        return $this->depositRuleService ?? new DepositRuleService();
    }

    private function packageService(): PackagePriceService
    {
        return $this->packagePriceService ?? new PackagePriceService();
    }

    private function specialDayService(): SpecialDayPriceService
    {
        return $this->specialDayPriceService ?? new SpecialDayPriceService();
    }

    private function businessHourService(): BusinessHourService
    {
        return $this->businessHourService ?? new BusinessHourService();
    }

    private function formatMoney(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }
}
