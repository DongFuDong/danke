<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\DTO;

final readonly class WithdrawalQueryDto
{
    /**
     * @param array<string, mixed> $filters
     */
    public function __construct(
        public ?string $requestNo = null,
        public ?int $franchiseeId = null,
        public ?string $status = null,
        public ?string $payoutStatus = null,
        public ?string $channelType = null,
        public array $filters = [],
    ) {
    }
}
