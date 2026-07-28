<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Application\Mappers;

class LegacyStorePriceMapper
{
    /**
     * @param array<string, mixed> $legacyStorePrice
     * @return array<string, mixed>
     */
    public function map(array $legacyStorePrice): array
    {
        return [
            'scope_type' => 'store',
            'store_id' => $this->intOrNull($legacyStorePrice['store_id'] ?? null),
            'category_id' => null,
            'room_id' => null,
            'business_type' => $this->mapBusinessType($legacyStorePrice['type'] ?? null),
            'plan_name' => trim((string) ($legacyStorePrice['plan_name'] ?? '')),
            'duration_minutes' => $this->intOrNull($legacyStorePrice['plan_time'] ?? null) ?? 0,
            'sale_price' => $this->decimalOrDefault($legacyStorePrice['plan_price'] ?? null, '0.00'),
            'enabled' => ($this->intOrNull($legacyStorePrice['status'] ?? null) ?? 0) === 1,
            'sort_order' => 0,
            'version' => 1,
            'effective_from' => null,
            'effective_to' => null,
            'legacy_store_price_id' => $this->intOrNull($legacyStorePrice['id'] ?? null),
            'meta' => [
                'legacy_type_code' => $this->intOrNull($legacyStorePrice['type'] ?? null),
            ],
        ];
    }

    private function mapBusinessType(mixed $legacyType): string
    {
        return match ((string) $legacyType) {
            '1' => 'billiards',
            '2' => 'chess_card',
            default => 'general',
        };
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
