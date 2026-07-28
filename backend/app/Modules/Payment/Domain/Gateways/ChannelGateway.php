<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\Gateways;

interface ChannelGateway
{
    public function channelCode(): string;
}
