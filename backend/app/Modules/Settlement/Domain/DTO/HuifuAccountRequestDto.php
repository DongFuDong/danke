<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\DTO;

final readonly class HuifuAccountRequestDto
{
    /**
     * @param array<string, mixed> $subjectProfile
     * @param array<string, mixed> $businessProfile
     */
    public function __construct(
        public int $franchiseeId,
        public string $accountNo,
        public string $subjectType,
        public string $subjectName,
        public string $merchantNo,
        public array $subjectProfile = [],
        public array $businessProfile = [],
    ) {
    }
}
