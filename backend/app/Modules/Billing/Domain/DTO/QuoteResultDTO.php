<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\DTO;

final readonly class QuoteResultDTO
{
    /**
     * @param array<string, mixed> $billingResult
     * @param array<string, mixed> $priceBreakdown
     * @param array<string, mixed> $committedSnapshot
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $scenario,
        public string $quoteToken,
        public string $versionFingerprint,
        public bool $reused,
        public array $billingResult = [],
        public array $priceBreakdown = [],
        public array $committedSnapshot = [],
        public array $metadata = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'scenario' => $this->scenario,
            'quote_token' => $this->quoteToken,
            'version_fingerprint' => $this->versionFingerprint,
            'reused' => $this->reused,
            'billing_result' => $this->billingResult,
            'price_breakdown' => $this->priceBreakdown,
            'committed_snapshot' => $this->committedSnapshot,
            'metadata' => $this->metadata,
        ];
    }
}
