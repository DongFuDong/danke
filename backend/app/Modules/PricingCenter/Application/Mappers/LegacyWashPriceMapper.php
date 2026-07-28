<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Application\Mappers;

class LegacyWashPriceMapper
{
    /**
     * Legacy hy_wash_price mapping notes:
     * - hy_wash_price.store_id -> price_rules.store_id
     * - hy_wash_price.carport_cate_id -> price_rules.category_id when carport_id is empty
     * - hy_wash_price.carport_id -> price_rules.room_id when room-level override exists
     * - hy_wash_price.start/end -> price_rule_segments.start_time/end_time
     * - hy_wash_price.second_interval -> price_rule_segments.duration_seconds
     * - hy_wash_price.price -> price_rule_segments.hourly_price
     * - hy_wash_price.price_per_second -> price_rule_segments.price_per_second_cent
     * - hy_wash_price.yajin -> price_rule_segments.deposit_amount and deposit_rules.deposit_amount
     * - hy_wash_price.min_spend -> price_rule_segments.minimum_charge_amount
     * - hy_wash_price.min_spend_time -> price_rule_segments.minimum_charge_duration_seconds
     * - hy_wash_price.no_deposit_list (legacy hour counts) -> price_rule_segments.waiver_duration_minutes
     * - hy_wash_price.base_price/over_price remain legacy compatibility metadata for replay and comparison
     *
     * @param array<string, mixed> $legacyWashPrice
     * @return array<string, mixed>
     */
    public function map(array $legacyWashPrice): array
    {
        $scopeType = $this->detectScopeType($legacyWashPrice);
        $waiverHours = $this->decodeIntList($legacyWashPrice['no_deposit_list'] ?? null);
        $waiverDurationMinutes = array_map(
            static fn (int $hours): int => $hours * 60,
            $waiverHours
        );

        return [
            'rule' => [
                'rule_no' => sprintf('WASH-%s', (string) ($legacyWashPrice['id'] ?? 'draft')),
                'scope_type' => $scopeType,
                'store_id' => $this->intOrNull($legacyWashPrice['store_id'] ?? null),
                'category_id' => $scopeType === 'category' ? $this->intOrNull($legacyWashPrice['carport_cate_id'] ?? null) : null,
                'room_id' => $scopeType === 'room' ? $this->intOrNull($legacyWashPrice['carport_id'] ?? null) : null,
                'business_type' => $this->mapBusinessType($legacyWashPrice['type'] ?? null),
                'version' => 1,
                'effective_from' => null,
                'effective_to' => null,
                'enabled' => true,
                'priority' => 0,
                'meta' => [
                    'legacy_wash_price_id' => $this->intOrNull($legacyWashPrice['id'] ?? null),
                ],
            ],
            'segment' => [
                'legacy_wash_price_id' => $this->intOrNull($legacyWashPrice['id'] ?? null),
                'start_time' => $this->stringOrDefault($legacyWashPrice['start'] ?? null, '00:00:00'),
                'end_time' => $this->stringOrDefault($legacyWashPrice['end'] ?? null, '00:00:00'),
                'duration_seconds' => $this->intOrNull($legacyWashPrice['second_interval'] ?? null) ?? 0,
                'hourly_price' => $this->decimalOrDefault($legacyWashPrice['price'] ?? null, '0.00'),
                'price_per_second_cent' => $this->pricePerSecondCent($legacyWashPrice),
                'deposit_amount' => $this->decimalOrDefault($legacyWashPrice['yajin'] ?? null, '0.00'),
                'minimum_charge_amount' => $this->decimalOrDefault($legacyWashPrice['min_spend'] ?? null, '0.00'),
                'minimum_charge_duration_seconds' => $this->intOrNull($legacyWashPrice['min_spend_time'] ?? null) ?? 0,
                'waiver_duration_minutes' => $waiverDurationMinutes,
                'sort_order' => 0,
                'meta' => [
                    'legacy_base_price' => $this->decimalOrDefault($legacyWashPrice['base_price'] ?? null, '0.00'),
                    'legacy_over_price' => $this->decimalOrDefault($legacyWashPrice['over_price'] ?? null, '0.00'),
                    'legacy_no_deposit_hours' => $waiverHours,
                ],
            ],
            'deposit_rule' => [
                'scope_type' => $scopeType,
                'store_id' => $this->intOrNull($legacyWashPrice['store_id'] ?? null),
                'category_id' => $scopeType === 'category' ? $this->intOrNull($legacyWashPrice['carport_cate_id'] ?? null) : null,
                'room_id' => $scopeType === 'room' ? $this->intOrNull($legacyWashPrice['carport_id'] ?? null) : null,
                'deposit_amount' => $this->decimalOrDefault($legacyWashPrice['yajin'] ?? null, '0.00'),
                'deposit_mode' => 'required',
                'waiver_duration_minutes' => $waiverDurationMinutes,
                'version' => 1,
                'effective_from' => null,
                'effective_to' => null,
                'enabled' => true,
                'meta' => [
                    'legacy_wash_price_id' => $this->intOrNull($legacyWashPrice['id'] ?? null),
                ],
            ],
        ];
    }

    private function detectScopeType(array $legacyWashPrice): string
    {
        $roomId = $this->intOrNull($legacyWashPrice['carport_id'] ?? null);

        return $roomId !== null && $roomId > 0 ? 'room' : 'category';
    }

    /**
     * @return list<int>
     */
    private function decodeIntList(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $decoded = is_string($value) ? json_decode($value, true) : $value;
        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (mixed $item): int => (int) $item,
            $decoded
        ), static fn (int $item): bool => $item > 0));
    }

    private function mapBusinessType(mixed $legacyType): string
    {
        return match ((string) $legacyType) {
            '1' => 'billiards',
            '2' => 'chess_card',
            default => 'general',
        };
    }

    private function pricePerSecondCent(array $legacyWashPrice): string
    {
        $stored = $this->decimalOrNull($legacyWashPrice['price_per_second'] ?? null);
        if ($stored !== null && (float) $stored > 0.0) {
            return $stored;
        }

        $hourlyPrice = (float) $this->decimalOrDefault($legacyWashPrice['price'] ?? null, '0.00');
        if ($hourlyPrice <= 0.0) {
            return '0.0000';
        }

        return number_format(($hourlyPrice * 100) / 3600, 4, '.', '');
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function decimalOrNull(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return number_format((float) $value, 4, '.', '');
    }

    private function decimalOrDefault(mixed $value, string $default): string
    {
        if ($value === null || $value === '') {
            return $default;
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function stringOrDefault(mixed $value, string $default): string
    {
        $string = trim((string) $value);

        return $string === '' ? $default : $string;
    }
}
