<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\Gateways;

use App\Modules\Payment\Domain\DTO\RefundQueryDto;
use App\Modules\Payment\Domain\DTO\RefundRequestDto;
use App\Modules\Payment\Domain\DTO\RefundResultDto;

interface RefundGateway
{
    public function gatewayCode(): string;

    public function requestRefund(RefundRequestDto $request): RefundResultDto;

    public function queryRefund(RefundQueryDto $request): RefundResultDto;
}
