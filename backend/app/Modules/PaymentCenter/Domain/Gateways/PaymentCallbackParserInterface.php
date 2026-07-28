<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\Gateways;

use App\Modules\PaymentCenter\Domain\DTO\ParsedPaymentCallbackDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackIngressDto;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;

interface PaymentCallbackParserInterface
{
    public function channelCode(): PaymentChannel;

    public function parse(PaymentCallbackIngressDto $ingress): ParsedPaymentCallbackDto;
}
