<?php

declare(strict_types=1);

namespace App\Modules\StoreInitialization\Domain\Entities;

final readonly class PriceRuleTemplate
{
    /**
     * @param list<array<string, mixed>> $segments
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public ?int $storeTemplateId,
        public string $businessType,
        public string $scopeType = 'category',
        public string $ruleName = '',
        public array $segments = [],
        public ?array $meta = null,
    ) {
    }
}
