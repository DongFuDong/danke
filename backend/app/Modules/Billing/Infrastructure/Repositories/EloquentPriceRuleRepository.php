<?php

declare(strict_types=1);

namespace App\Modules\Billing\Infrastructure\Repositories;

use App\Modules\Billing\Domain\Contracts\PriceRuleRepository;
use App\Modules\Billing\Domain\Objects\BillingContext;
use App\Modules\Billing\Infrastructure\Models\BillingRuleModel;
use App\Modules\Billing\Infrastructure\Models\PriceTimeRangeModel;
use App\Modules\PricingCenter\Domain\Entities\PriceRule;
use App\Modules\PricingCenter\Domain\Entities\PriceSegment;
use DateTimeImmutable;

class EloquentPriceRuleRepository implements PriceRuleRepository
{
    public function findApplicableRules(BillingContext $context): array
    {
        $query = BillingRuleModel::query()
            ->where('enabled_flag', true)
            ->where(function ($builder) use ($context): void {
                $builder->where('business_type', 'general')
                    ->orWhere('business_type', $context->businessType);
            })
            ->where(function ($builder) use ($context): void {
                $builder
                    ->when($context->roomId !== null, function ($roomScope) use ($context): void {
                        $roomScope->orWhere(function ($query) use ($context): void {
                            $query->where('scope_type', 'room')
                                ->where('room_id', $context->roomId);
                        });
                    })
                    ->when($context->categoryId !== null, function ($categoryScope) use ($context): void {
                        $categoryScope->orWhere(function ($query) use ($context): void {
                            $query->where('scope_type', 'category')
                                ->where('category_id', $context->categoryId);

                            if ($context->storeId !== null) {
                                $query->where(function ($storeConstraint) use ($context): void {
                                    $storeConstraint->whereNull('store_id')
                                        ->orWhere('store_id', $context->storeId);
                                });
                            }
                        });
                    })
                    ->when($context->storeId !== null, function ($storeScope) use ($context): void {
                        $storeScope->orWhere(function ($query) use ($context): void {
                            $query->where('scope_type', 'store')
                                ->where('store_id', $context->storeId);
                        });
                    });
            });

        return $query
            ->orderByDesc('version')
            ->orderByDesc('priority')
            ->get()
            ->map(fn (BillingRuleModel $model): PriceRule => $this->mapRule($model))
            ->all();
    }

    public function findSegmentsForRules(array $ruleIds): array
    {
        if ($ruleIds === []) {
            return [];
        }

        return PriceTimeRangeModel::query()
            ->whereIn('billing_rule_id', $ruleIds)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (PriceTimeRangeModel $model): PriceSegment => $this->mapSegment($model))
            ->all();
    }

    private function mapRule(BillingRuleModel $model): PriceRule
    {
        return new PriceRule(
            id: $this->intOrNull($model->getAttribute('id')),
            ruleNo: (string) $model->getAttribute('rule_no'),
            scopeType: (string) $model->getAttribute('scope_type'),
            storeId: $this->intOrNull($model->getAttribute('store_id')),
            categoryId: $this->intOrNull($model->getAttribute('category_id')),
            roomId: $this->intOrNull($model->getAttribute('room_id')),
            businessType: (string) ($model->getAttribute('business_type') ?? 'general'),
            version: (int) ($model->getAttribute('version') ?? 1),
            effectiveFrom: $this->datetimeOrNull($model->getAttribute('effective_from')),
            effectiveTo: $this->datetimeOrNull($model->getAttribute('effective_to')),
            enabled: (bool) ($model->getAttribute('enabled_flag') ?? true),
            priority: (int) ($model->getAttribute('priority') ?? 0),
            meta: $model->getAttribute('meta'),
            billingStrategy: (string) ($model->getAttribute('billing_strategy') ?? 'minute'),
        );
    }

    private function mapSegment(PriceTimeRangeModel $model): PriceSegment
    {
        $priceType = (string) ($model->getAttribute('price_type') ?? 'minute');
        $packagePrice = $this->decimalOrNull($model->getAttribute('package_price'));
        $packageMinutes = $this->intOrNull($model->getAttribute('package_minutes'));
        $hourlyPrice = $this->decimalString($model->getAttribute('hourly_price'));
        $pricePerSecondCent = $this->decimalString($model->getAttribute('price_per_second_cent'), 4);

        if ($priceType === 'package_block' && $packagePrice !== null && $packageMinutes !== null && $packageMinutes > 0) {
            $hourlyPrice = number_format(((float) $packagePrice / $packageMinutes) * 60, 2, '.', '');
            $pricePerSecondCent = number_format((((float) $packagePrice * 100) / ($packageMinutes * 60)), 4, '.', '');
        }

        return new PriceSegment(
            id: $this->intOrNull($model->getAttribute('id')),
            priceRuleId: $this->intOrNull($model->getAttribute('billing_rule_id')),
            startTime: (string) $model->getAttribute('start_time'),
            endTime: (string) $model->getAttribute('end_time'),
            durationSeconds: (int) ($model->getAttribute('duration_seconds') ?? 0),
            hourlyPrice: $hourlyPrice,
            pricePerSecondCent: $pricePerSecondCent,
            depositAmount: $this->decimalString($model->getAttribute('deposit_amount')),
            minimumChargeAmount: $this->decimalString($model->getAttribute('minimum_charge_amount')),
            minimumChargeDurationSeconds: (int) ($model->getAttribute('minimum_charge_duration_seconds') ?? 0),
            waiverDurationMinutes: $this->normalizeWaiverDurations($model->getAttribute('waiver_duration_minutes')),
            sortOrder: (int) ($model->getAttribute('sort_order') ?? 0),
            legacyWashPriceId: $this->intOrNull($model->getAttribute('legacy_wash_price_id')),
            meta: $model->getAttribute('meta'),
            weekday: $this->intOrNull($model->getAttribute('weekday')),
            enabled: (bool) ($model->getAttribute('enabled_flag') ?? true),
            priceType: $priceType,
            packagePrice: $packagePrice,
            packageMinutes: $packageMinutes,
        );
    }

    private function intOrNull(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }

    private function datetimeOrNull(mixed $value): ?DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeImmutable) {
            return $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        return new DateTimeImmutable((string) $value);
    }

    private function decimalString(mixed $value, int $scale = 2): string
    {
        return number_format((float) ($value ?? 0), $scale, '.', '');
    }

    private function decimalOrNull(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }

    /**
     * @return list<int>
     */
    private function normalizeWaiverDurations(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_map(static fn (mixed $item): int => (int) $item, $value));
    }
}
