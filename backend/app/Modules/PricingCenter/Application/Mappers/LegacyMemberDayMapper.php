<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Application\Mappers;

class LegacyMemberDayMapper
{
    /**
     * @param array<string, mixed> $legacyMemberDay
     * @return list<array<string, mixed>>
     */
    public function map(array $legacyMemberDay): array
    {
        $rows = [];
        $storeId = $this->intOrNull($legacyMemberDay['store_id'] ?? null);
        $legacyId = $this->intOrNull($legacyMemberDay['id'] ?? null);
        $baseRow = [
            'scope_type' => 'store',
            'store_id' => $storeId,
            'category_id' => null,
            'room_id' => null,
            'business_type' => 'general',
            'override_base_duration_minutes' => $this->intOrNull($legacyMemberDay['time'] ?? null),
            'override_base_price' => $this->decimalOrDefault($legacyMemberDay['base_price'] ?? null, '0.00'),
            'override_over_price' => $this->decimalOrDefault($legacyMemberDay['over_price'] ?? null, '0.00'),
            'version' => 1,
            'effective_from' => null,
            'effective_to' => null,
            'enabled' => true,
            'legacy_member_day_id' => $legacyId,
        ];

        $week = $this->intOrNull($legacyMemberDay['week'] ?? null);
        if ($week !== null && $week >= 0 && $week <= 6) {
            $rows[] = array_merge($baseRow, [
                'rule_type' => 'weekday',
                'rule_value' => (string) $week,
                'meta' => ['legacy_week' => $week],
            ]);
        }

        foreach ($this->explodeIntList((string) ($legacyMemberDay['day'] ?? '')) as $day) {
            $rows[] = array_merge($baseRow, [
                'rule_type' => 'month_day',
                'rule_value' => (string) $day,
                'meta' => ['legacy_day' => $day],
            ]);
        }

        return $rows;
    }

    /**
     * @return list<int>
     */
    private function explodeIntList(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (string $item): int => (int) trim($item),
            explode(',', $raw)
        ), static fn (int $day): bool => $day > 0 && $day <= 31));
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function decimalOrDefault(mixed $value, string $default): string
    {
        if ($value === null || $value === '') {
            return $default;
        }

        return number_format((float) $value, 2, '.', '');
    }
}
