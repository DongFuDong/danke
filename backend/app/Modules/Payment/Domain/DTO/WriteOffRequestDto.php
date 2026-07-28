<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\DTO;

final readonly class WriteOffRequestDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $businessNo,
        public string $assetCode,
        public ?string $authCode = null,
        public ?string $amount = null,
        public ?string $scene = null,
        public array $metadata = [],
    ) {
    }
}
