<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\Gateways;

use App\Modules\Payment\Domain\DTO\WriteOffRequestDto;
use App\Modules\Payment\Domain\DTO\WriteOffResultDto;

interface WriteOffChannelGateway extends ChannelGateway
{
    public function verify(WriteOffRequestDto $request): WriteOffResultDto;

    public function reserve(WriteOffRequestDto $request): WriteOffResultDto;

    public function consume(WriteOffRequestDto $request): WriteOffResultDto;

    public function reverse(WriteOffRequestDto $request): WriteOffResultDto;
}
