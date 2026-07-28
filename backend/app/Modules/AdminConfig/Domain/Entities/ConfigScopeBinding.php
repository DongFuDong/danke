<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Domain\Entities;

use App\Modules\AdminConfig\Domain\Enums\ConfigScopeType;

final readonly class ConfigScopeBinding
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public ConfigScopeType $scopeType,
        public ?int $franchiseeId = null,
        public ?int $storeId = null,
        public ?int $categoryId = null,
        public array $metadata = [],
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        $scopeType = ConfigScopeType::from((string) ($payload['scope_type'] ?? ConfigScopeType::PLATFORM->value));

        return new self(
            scopeType: $scopeType,
            franchiseeId: self::intOrNull($payload['franchisee_id'] ?? null),
            storeId: self::intOrNull($payload['store_id'] ?? null),
            categoryId: self::intOrNull($payload['category_id'] ?? null),
            metadata: isset($payload['metadata']) && is_array($payload['metadata']) ? $payload['metadata'] : [],
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    public function matches(array $context): bool
    {
        return match ($this->scopeType) {
            ConfigScopeType::PLATFORM => true,
            ConfigScopeType::FRANCHISEE => $this->franchiseeId !== null
                && $this->franchiseeId === self::intOrNull($context['franchisee_id'] ?? null),
            ConfigScopeType::STORE => $this->storeId !== null
                && $this->storeId === self::intOrNull($context['store_id'] ?? null),
            ConfigScopeType::CATEGORY => $this->categoryId !== null
                && $this->categoryId === self::intOrNull($context['category_id'] ?? null)
                && (
                    $this->storeId === null
                    || $this->storeId === self::intOrNull($context['store_id'] ?? null)
                ),
        };
    }

    public function sameIdentity(self $other): bool
    {
        return $this->scopeType === $other->scopeType
            && $this->franchiseeId === $other->franchiseeId
            && $this->storeId === $other->storeId
            && $this->categoryId === $other->categoryId;
    }

    public function rank(): int
    {
        return $this->scopeType->rank();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'scope_type' => $this->scopeType->value,
            'franchisee_id' => $this->franchiseeId,
            'store_id' => $this->storeId,
            'category_id' => $this->categoryId,
            'metadata' => $this->metadata,
        ];
    }

    private static function intOrNull(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }
}
