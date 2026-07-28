<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Domain\DTO;

final readonly class PriceConfigFormDTO
{
    /**
     * @param array<string, mixed> $scope
     * @param list<array<string, mixed>> $segments
     * @param list<array<string, mixed>> $packages
     * @param array<string, mixed> $meta
     */
    public function __construct(
        public array $scope = [],
        public array $segments = [],
        public array $packages = [],
        public array $meta = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'scope' => $this->scope,
            'segments' => $this->segments,
            'packages' => $this->packages,
            'meta' => $this->meta,
        ];
    }
}
