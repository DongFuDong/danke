<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\DTO;

final readonly class WriteOffResultDto
{
    public const STATUS_VERIFIED = 'VERIFIED';
    public const STATUS_RESERVED = 'RESERVED';
    public const STATUS_CONSUMED = 'CONSUMED';
    public const STATUS_REVERSED = 'REVERSED';
    public const STATUS_FAILED = 'FAILED';
    public const STATUS_PLACEHOLDER = 'PLACEHOLDER';

    /**
     * @param array<string, mixed> $rawPayload
     */
    public function __construct(
        public bool $successful,
        public string $status,
        public string $channelCode,
        public ?string $businessNo = null,
        public ?string $assetCode = null,
        public ?string $message = null,
        public array $rawPayload = [],
    ) {
    }
}
