<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\Gateways;

use App\Modules\Payment\Domain\DTO\PaymentQueryDto;
use App\Modules\Payment\Domain\DTO\PaymentRequestDto;
use App\Modules\Payment\Domain\DTO\PaymentResultDto;
use App\Modules\Payment\Domain\DTO\RefundQueryDto;
use App\Modules\Payment\Domain\DTO\RefundRequestDto;
use App\Modules\Payment\Domain\DTO\RefundResultDto;

interface MoneyChannelGateway extends ChannelGateway
{
    public function createPayment(PaymentRequestDto $request): PaymentResultDto;

    public function queryPayment(PaymentQueryDto $request): PaymentResultDto;

    public function refund(RefundRequestDto $request): RefundResultDto;

    public function queryRefund(RefundQueryDto $request): RefundResultDto;
}
