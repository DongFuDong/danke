<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\DTO;

final readonly class RefundReleasePrecheckResultDto
{
    /**
     * @param list<string> $warnings
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public bool $allowed,
        public bool $requiresManualReview = false,
        public array $warnings = [],
        public array $metadata = [],
    ) {
    }
}
