<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Domain\DTO;

use App\Modules\RefundCenter\Domain\Enums\RefundReviewDecision;

final readonly class RefundReviewDto
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $refundNo,
        public RefundReviewDecision $decision,
        public ?string $approvedAmount = null,
        public ?string $remark = null,
        public ?int $reviewerId = null,
        public ?string $reviewerType = null,
        public array $metadata = [],
    ) {
    }
}
