<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Domain\Entities;

use App\Modules\AdminConfig\Domain\Enums\ConfigVersionStatus;
use DateTimeImmutable;

final readonly class ConfigEffectiveWindow
{
    public function __construct(
        public ?DateTimeImmutable $effectiveFrom = null,
        public ?DateTimeImmutable $effectiveTo = null,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(
            effectiveFrom: self::dateOrNull($payload['effective_from'] ?? null),
            effectiveTo: self::dateOrNull($payload['effective_to'] ?? null),
        );
    }

    public function resolveStatus(DateTimeImmutable $at): ConfigVersionStatus
    {
        if ($this->effectiveFrom !== null && $at < $this->effectiveFrom) {
            return ConfigVersionStatus::SCHEDULED;
        }

        if ($this->effectiveTo !== null && $at > $this->effectiveTo) {
            return ConfigVersionStatus::EXPIRED;
        }

        return ConfigVersionStatus::ACTIVE;
    }

    public function overlaps(self $other): bool
    {
        $thisStart = $this->effectiveFrom?->getTimestamp() ?? PHP_INT_MIN;
        $thisEnd = $this->effectiveTo?->getTimestamp() ?? PHP_INT_MAX;
        $otherStart = $other->effectiveFrom?->getTimestamp() ?? PHP_INT_MIN;
        $otherEnd = $other->effectiveTo?->getTimestamp() ?? PHP_INT_MAX;

        return $thisStart <= $otherEnd && $otherStart <= $thisEnd;
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'effective_from' => $this->effectiveFrom?->format(DATE_ATOM),
            'effective_to' => $this->effectiveTo?->format(DATE_ATOM),
        ];
    }

    private static function dateOrNull(mixed $value): ?DateTimeImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return new DateTimeImmutable(trim($value));
    }
}
