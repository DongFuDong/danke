<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Application\Validators;

use App\Modules\AdminConfig\Domain\Entities\ConfigEffectiveWindow;
use App\Modules\AdminConfig\Domain\Entities\ConfigScopeBinding;
use DateTimeImmutable;

class DiscountConfigValidator
{
    public function __construct(
        private readonly ScopeConflictValidator $scopeConflictValidator,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<int, mixed> $existingVersions
     */
    public function validate(array $payload, array $existingVersions = [], ?DateTimeImmutable $at = null): void
    {
        $scopeBinding = ConfigScopeBinding::fromArray((array) ($payload['scope'] ?? []));
        $window = ConfigEffectiveWindow::fromPayload($payload);
        $at ??= new DateTimeImmutable('now');

        $this->scopeConflictValidator->assertNoTimePeriodConflict(
            array_values((array) ($payload['campaign_windows'] ?? $payload['time_periods'] ?? [])),
            'discount.campaign_windows'
        );
        $this->scopeConflictValidator->assertNoPackageConflict(
            array_values((array) ($payload['recharge_rules'] ?? []))
        );
        $this->scopeConflictValidator->assertNoHistoricalWindowConflict(
            $existingVersions,
            $scopeBinding,
            $window,
            $at,
        );
    }
}
