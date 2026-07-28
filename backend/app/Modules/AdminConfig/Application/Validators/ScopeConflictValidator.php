<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Application\Validators;

use App\Modules\AdminConfig\Domain\Entities\ConfigEffectiveWindow;
use App\Modules\AdminConfig\Domain\Entities\ConfigScopeBinding;
use App\Modules\AdminConfig\Domain\Entities\ConfigVersion;
use DateTimeImmutable;
use InvalidArgumentException;

class ScopeConflictValidator
{
    /**
     * @param list<array<string, mixed>> $periods
     */
    public function assertNoTimePeriodConflict(array $periods, string $label = 'time_periods'): void
    {
        $normalized = [];

        foreach ($periods as $index => $period) {
            $start = $this->readTime($period['start_time'] ?? $period['start'] ?? null);
            $end = $this->readTime($period['end_time'] ?? $period['end'] ?? null);

            if ($start === null || $end === null || $start >= $end) {
                throw new InvalidArgumentException(sprintf('%s[%d] has an invalid time range.', $label, $index));
            }

            $normalized[] = ['start' => $start, 'end' => $end];
        }

        usort(
            $normalized,
            static fn (array $left, array $right): int => strcmp($left['start'], $right['start'])
        );

        for ($i = 1, $count = count($normalized); $i < $count; $i++) {
            if ($normalized[$i]['start'] < $normalized[$i - 1]['end']) {
                throw new InvalidArgumentException(sprintf('%s contains overlapping time periods.', $label));
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $packages
     */
    public function assertNoPackageConflict(array $packages): void
    {
        $seen = [];

        foreach ($packages as $package) {
            $key = trim((string) ($package['package_code'] ?? $package['plan_name'] ?? ''));
            if ($key === '') {
                continue;
            }

            if (isset($seen[$key])) {
                throw new InvalidArgumentException('packages contain duplicated package definitions.');
            }

            $seen[$key] = true;
        }
    }

    /**
     * @param list<ConfigVersion> $versions
     */
    public function assertNoHistoricalWindowConflict(
        array $versions,
        ConfigScopeBinding $binding,
        ConfigEffectiveWindow $window,
        DateTimeImmutable $at,
    ): void {
        foreach ($versions as $version) {
            if (! $version instanceof ConfigVersion) {
                continue;
            }

            if (! $version->scopeBinding->sameIdentity($binding)) {
                continue;
            }

            if ($version->currentStatus($at)->value === 'superseded') {
                continue;
            }

            if ($version->effectiveWindow->overlaps($window)
                && $version->declaredStatus->value === 'scheduled'
                && $window->resolveStatus($at)->value === 'scheduled'
            ) {
                throw new InvalidArgumentException('scheduled config versions for the same scope cannot overlap.');
            }
        }
    }

    private function readTime(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $value) === 1 ? $value : null;
    }
}
