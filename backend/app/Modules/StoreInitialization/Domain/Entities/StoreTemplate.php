<?php

declare(strict_types=1);

namespace App\Modules\StoreInitialization\Domain\Entities;

final readonly class StoreTemplate
{
    /**
     * @param list<string> $storeTypes
     * @param list<RoomTemplate> $roomTemplates
     * @param list<DeviceTemplate> $deviceTemplates
     * @param list<PriceRuleTemplate> $priceRuleTemplates
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public ?int $id,
        public string $templateNo,
        public string $name,
        public array $storeTypes,
        public string $storeStatus = 'draft',
        public bool $enabled = true,
        public string $staffCredentialMode = 'password_setup_required',
        public array $roomTemplates = [],
        public array $deviceTemplates = [],
        public array $priceRuleTemplates = [],
        public ?array $meta = null,
    ) {
    }
}
