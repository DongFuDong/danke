<?php

declare(strict_types=1);

namespace App\Modules\StoreInitialization\Application\DTO;

final readonly class InitializationPreviewDto
{
    /**
     * @param list<array<string, mixed>> $stores
     * @param list<array<string, mixed>> $rooms
     * @param list<array<string, mixed>> $devices
     * @param list<array<string, mixed>> $prices
     * @param array<string, mixed> $meta
     */
    public function __construct(
        public int $templateId,
        public string $templateName,
        public array $stores,
        public array $rooms,
        public array $devices,
        public array $prices,
        public array $meta = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'template_id' => $this->templateId,
            'template_name' => $this->templateName,
            'stores' => $this->stores,
            'rooms' => $this->rooms,
            'devices' => $this->devices,
            'prices' => $this->prices,
            'meta' => $this->meta,
        ];
    }
}
