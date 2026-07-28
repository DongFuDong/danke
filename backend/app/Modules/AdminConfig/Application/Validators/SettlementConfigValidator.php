<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Application\Validators;

use App\Modules\AdminConfig\Domain\Entities\ConfigEffectiveWindow;
use App\Modules\AdminConfig\Domain\Entities\ConfigScopeBinding;
use DateTimeImmutable;
use InvalidArgumentException;

class SettlementConfigValidator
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
        $platformRate = $this->ratio($payload['platform_rate'] ?? null);
        $franchiseeRate = $this->ratio($payload['franchisee_rate'] ?? null);
        $agentRate = $this->ratio($payload['agent_rate'] ?? null);
        $withdrawFeeRatio = $this->ratio($payload['withdraw_fee_ratio'] ?? null);
        $agentWithdrawFeeRatio = $this->ratio($payload['agent_withdraw_fee_ratio'] ?? null);

        foreach ([
            'platform_rate' => $platformRate,
            'franchisee_rate' => $franchiseeRate,
            'agent_rate' => $agentRate,
            'withdraw_fee_ratio' => $withdrawFeeRatio,
            'agent_withdraw_fee_ratio' => $agentWithdrawFeeRatio,
        ] as $field => $ratio) {
            if ($ratio < 0 || $ratio > 100) {
                throw new InvalidArgumentException(sprintf('%s must stay between 0 and 100.', $field));
            }
        }

        if (($platformRate + $franchiseeRate + $agentRate) > 100.0001) {
            throw new InvalidArgumentException('profit sharing ratios cannot exceed 100%.');
        }

        $this->scopeConflictValidator->assertNoHistoricalWindowConflict(
            $existingVersions,
            $scopeBinding,
            $window,
            $at,
        );
    }

    private function ratio(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return (float) $value;
        }

        return 0.0;
    }
}
