<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\Contracts;

use App\Modules\Settlement\Domain\DTO\RefundReleasePrecheckRequestDto;
use App\Modules\Settlement\Domain\DTO\RefundReleasePrecheckResultDto;

interface RefundReleasePrecheckInterface
{
    public function inspect(RefundReleasePrecheckRequestDto $request): RefundReleasePrecheckResultDto;
}
