<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Application\Services;

use App\Modules\AdminConfig\Domain\Entities\ConfigEffectiveWindow;
use App\Modules\AdminConfig\Domain\Entities\ConfigScopeBinding;
use App\Modules\AdminConfig\Domain\Entities\ConfigVersion;
use App\Modules\AdminConfig\Domain\Enums\ConfigScopeType;
use App\Modules\AdminConfig\Domain\Enums\ConfigVersionStatus;
use DateTimeImmutable;

class AdminConfigCenter
{
    /**
     * @return list<string>
     */
    public function supportedScopes(): array
    {
        return array_map(
            static fn (ConfigScopeType $type): string => $type->value,
            ConfigScopeType::cases()
        );
    }

    /**
     * @return list<string>
     */
    public function supportedStatuses(): array
    {
        return array_map(
            static fn (ConfigVersionStatus $status): string => $status->value,
            ConfigVersionStatus::cases()
        );
    }

    /**
     * @param list<ConfigVersion> $versions
     * @param callable(array<string, mixed>, array<int, mixed>, ?DateTimeImmutable): void $validator
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $merchantContext
     * @return array<string, mixed>
     */
    public function registerVersion(
        string $configType,
        array &$versions,
        callable $validator,
        array $payload,
        MerchantConfigScopeGuard $scopeGuard,
        array $merchantContext = [],
    ): array {
        $now = $this->dateOrNow($payload['now'] ?? null);
        $validator($payload, $versions, $now);

        $binding = ConfigScopeBinding::fromArray((array) ($payload['scope'] ?? []));
        if ($merchantContext !== []) {
            $scopeGuard->assertEditable($binding, $merchantContext);
        }

        $window = ConfigEffectiveWindow::fromPayload($payload);
        $declaredStatus = $this->declaredStatus($payload, $window, $now);
        $version = new ConfigVersion(
            id: count($versions) + 1,
            configType: $configType,
            versionNo: sprintf('%s-%04d', strtoupper($configType), count($versions) + 1),
            declaredStatus: $declaredStatus,
            effectiveWindow: $window,
            scopeBinding: $binding,
            payload: $payload,
            metadata: [
                'replace_active' => (bool) ($payload['replace_active'] ?? true),
                'source' => (string) ($payload['source'] ?? 'admin_config_center'),
            ],
            createdAt: $now,
        );

        if (($payload['replace_active'] ?? true) === true && $declaredStatus === ConfigVersionStatus::ACTIVE) {
            foreach ($versions as $existingVersion) {
                if (! $existingVersion->scopeBinding->sameIdentity($binding)) {
                    continue;
                }

                if ($existingVersion->currentStatus($now) !== ConfigVersionStatus::ACTIVE) {
                    continue;
                }

                $existingVersion->supersede($version->id);
            }
        }

        $versions[] = $version;

        return [
            'module' => 'AdminConfig',
            'surface' => 'config_version_write',
            'config_type' => $configType,
            'status' => 'accepted',
            'version' => $version->toArray($now),
            'supported_statuses' => $this->supportedStatuses(),
            'supported_scopes' => $this->supportedScopes(),
        ];
    }

    /**
     * @param list<ConfigVersion> $versions
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function indexVersions(string $configType, array $versions, array $filters = []): array
    {
        $now = $this->dateOrNow($filters['at'] ?? null);

        return [
            'module' => 'AdminConfig',
            'config_type' => $configType,
            'status' => 'placeholder',
            'filters' => $filters,
            'supported_statuses' => $this->supportedStatuses(),
            'supported_scopes' => $this->supportedScopes(),
            'versions' => array_map(
                static fn (ConfigVersion $version): array => $version->toArray($now),
                $versions
            ),
        ];
    }

    /**
     * @param list<ConfigVersion> $versions
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function resolveVersion(string $configType, array $versions, array $context, ?DateTimeImmutable $at = null): array
    {
        $at ??= $this->dateOrNow($context['at'] ?? null);
        $matched = array_values(array_filter(
            $versions,
            static fn (ConfigVersion $version): bool => $version->currentStatus($at) === ConfigVersionStatus::ACTIVE
                && $version->scopeBinding->matches($context)
        ));

        usort($matched, function (ConfigVersion $left, ConfigVersion $right): int {
            $rank = $right->scopeBinding->rank() <=> $left->scopeBinding->rank();
            if ($rank !== 0) {
                return $rank;
            }

            $leftTs = $left->effectiveWindow->effectiveFrom?->getTimestamp() ?? PHP_INT_MIN;
            $rightTs = $right->effectiveWindow->effectiveFrom?->getTimestamp() ?? PHP_INT_MIN;
            $tsRank = $rightTs <=> $leftTs;
            if ($tsRank !== 0) {
                return $tsRank;
            }

            return $right->id <=> $left->id;
        });

        $winner = $matched[0] ?? null;

        return [
            'module' => 'AdminConfig',
            'surface' => 'config_version_resolve',
            'config_type' => $configType,
            'resolved_at' => $at->format(DATE_ATOM),
            'supports_scope_override' => true,
            'matched_version' => $winner?->toArray($at),
            'match_count' => count($matched),
        ];
    }

    private function declaredStatus(
        array $payload,
        ConfigEffectiveWindow $window,
        DateTimeImmutable $now
    ): ConfigVersionStatus {
        $requested = trim((string) ($payload['status'] ?? ''));

        if ($requested === ConfigVersionStatus::DRAFT->value || ($payload['draft'] ?? false) === true) {
            return ConfigVersionStatus::DRAFT;
        }

        return $window->resolveStatus($now);
    }

    private function dateOrNow(mixed $value): DateTimeImmutable
    {
        if (is_string($value) && trim($value) !== '') {
            return new DateTimeImmutable(trim($value));
        }

        return new DateTimeImmutable('now');
    }
}
