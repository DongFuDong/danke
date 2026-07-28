<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

use App\Modules\Settlement\Domain\Contracts\RefundReleasePrecheckInterface;
use App\Modules\Settlement\Domain\DTO\RefundReleasePrecheckRequestDto;
use App\Modules\Settlement\Domain\DTO\RefundReleasePrecheckResultDto;

class PlaceholderRefundReleasePrecheckService implements RefundReleasePrecheckInterface
{
    public function inspect(RefundReleasePrecheckRequestDto $request): RefundReleasePrecheckResultDto
    {
        return new RefundReleasePrecheckResultDto(
            allowed: ! $request->settled,
            requiresManualReview: $request->settled,
            warnings: $request->settled
                ? ['Settled orders must pass settlement reversal precheck before refund execution.']
                : [],
            metadata: [
                'precheck_service' => self::class,
                'status' => 'placeholder',
            ],
        );
    }
}
