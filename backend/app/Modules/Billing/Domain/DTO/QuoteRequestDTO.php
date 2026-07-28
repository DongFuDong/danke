<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\DTO;

final readonly class QuoteRequestDTO
{
    /**
     * @param array<string, mixed> $payload
     * @param list<array<string, mixed>> $selectedDiscountAssets
     * @param list<array<string, mixed>> $discountBreakdown
     */
    public function __construct(
        public string $scenario,
        public array $payload = [],
        public ?string $quoteToken = null,
        public ?string $versionFingerprint = null,
        public array $selectedDiscountAssets = [],
        public array $discountBreakdown = [],
    ) {
    }
}
