<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Domain\DTO\QuoteRequestDTO;
use App\Modules\Billing\Domain\DTO\QuoteResultDTO;
use App\Modules\Billing\Domain\Objects\PriceRuleAggregate;

class QuoteService
{
    /**
     * @var array<string, array{version_fingerprint:string,expires_at:int,result:QuoteResultDTO}>
     */
    private array $quoteCache = [];

    public function __construct(
        private readonly BillingApplicationService $billingApplicationService,
        private readonly BillingSnapshotService $billingSnapshotService,
    ) {
    }

    public function preview(QuoteRequestDTO $request, ?PriceRuleAggregate $aggregate = null): QuoteResultDTO
    {
        $versionFingerprint = $request->versionFingerprint ?? $this->versionFingerprint($request, $aggregate);
        $quoteToken = $request->quoteToken ?? $this->issueQuoteToken($request, $versionFingerprint);

        if ($this->canReuse($quoteToken, $versionFingerprint)) {
            $cached = $this->quoteCache[$quoteToken];

            return new QuoteResultDTO(
                scenario: $cached['result']->scenario,
                quoteToken: $cached['result']->quoteToken,
                versionFingerprint: $cached['result']->versionFingerprint,
                reused: true,
                billingResult: $cached['result']->billingResult,
                priceBreakdown: $cached['result']->priceBreakdown,
                committedSnapshot: $cached['result']->committedSnapshot,
                metadata: $cached['result']->metadata + ['reuse_reason' => 'quote_token_version_match'],
            );
        }

        $payload = $request->payload + [
            'scenario' => $request->scenario,
            'selected_discount_assets' => $request->selectedDiscountAssets,
            'discount_breakdown' => $request->discountBreakdown,
        ];

        $billingResult = $this->billingApplicationService->preview($payload, $aggregate);
        $committedSnapshot = $this->billingSnapshotService->capturePreviewSnapshot(
            scenario: $request->scenario,
            billingResult: $billingResult,
            payload: $payload,
            versionFingerprint: $versionFingerprint,
            quoteToken: $quoteToken,
            snapshotType: 'preview',
            orderNo: isset($payload['order_no']) ? (string) $payload['order_no'] : null,
            parentOrderNo: isset($payload['parent_order_no']) ? (string) $payload['parent_order_no'] : null,
            renewalNo: isset($payload['renewal_no']) ? (string) $payload['renewal_no'] : null,
        );

        $quoteResult = new QuoteResultDTO(
            scenario: $request->scenario,
            quoteToken: $quoteToken,
            versionFingerprint: $versionFingerprint,
            reused: false,
            billingResult: $billingResult,
            priceBreakdown: $committedSnapshot['price_breakdown'] ?? [],
            committedSnapshot: $committedSnapshot,
            metadata: [
                'reuse_supported' => true,
            ],
        );

        $this->quoteCache[$quoteToken] = [
            'version_fingerprint' => $versionFingerprint,
            'expires_at' => time() + 300,
            'result' => $quoteResult,
        ];

        return $quoteResult;
    }

    public function invalidateQuoteToken(string $quoteToken): void
    {
        unset($this->quoteCache[$quoteToken]);
    }

    public function versionFingerprint(QuoteRequestDTO $request, ?PriceRuleAggregate $aggregate = null): string
    {
        $ruleVersions = array_map(
            static fn ($rule): string => (string) ($rule->ruleNo . ':' . $rule->version),
            $aggregate?->rules ?? []
        );
        $packageVersions = array_map(
            static fn ($package): string => (string) (($package->planName !== '' ? $package->planName : 'package') . ':' . $package->version),
            $aggregate?->packagePrices ?? []
        );

        $parts = [
            'scenario' => $request->scenario,
            'store_id' => $request->payload['store_id'] ?? null,
            'category_id' => $request->payload['category_id'] ?? null,
            'room_id' => $request->payload['room_id'] ?? null,
            'selected_package_id' => $request->payload['selected_package_id'] ?? null,
            'rules' => $ruleVersions,
            'packages' => $packageVersions,
        ];

        return hash('sha256', json_encode($parts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    private function canReuse(string $quoteToken, string $versionFingerprint): bool
    {
        if (! isset($this->quoteCache[$quoteToken])) {
            return false;
        }

        $cached = $this->quoteCache[$quoteToken];

        if ($cached['expires_at'] < time()) {
            unset($this->quoteCache[$quoteToken]);

            return false;
        }

        return $cached['version_fingerprint'] === $versionFingerprint;
    }

    private function issueQuoteToken(QuoteRequestDTO $request, string $versionFingerprint): string
    {
        return hash('sha256', json_encode([
            'scenario' => $request->scenario,
            'payload' => $request->payload,
            'version_fingerprint' => $versionFingerprint,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }
}
