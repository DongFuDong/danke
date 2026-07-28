<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Adapters;

class LegacyBillingSnapshotConverter
{
    /**
     * @param array<string, mixed> $legacyPayload
     * @return array<string, mixed>
     */
    public function convert(array $legacyPayload): array
    {
        $priceContent = $legacyPayload['price_content'] ?? null;
        $washPrice = $legacyPayload['in_wash_price'] ?? null;

        return [
            'legacy_source' => 'price_content_in_wash_price',
            'price_content' => $priceContent,
            'in_wash_price' => $washPrice,
            'snapshot_payload' => [
                'legacy_price_content' => $this->decodeJson($priceContent),
                'legacy_in_wash_price' => $this->decodeJson($washPrice),
            ],
            'metadata' => [
                'supports_legacy_snapshot_conversion' => true,
            ],
        ];
    }

    private function decodeJson(mixed $value): mixed
    {
        if (! is_string($value) || trim($value) === '') {
            return $value;
        }

        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }
}
