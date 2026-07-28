<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Repository;

use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;

interface PaymentChannelConfigRepositoryInterface
{
    /**
     * @return array<string, mixed>
     */
    public function getChannelConfig(PaymentChannel $channel): array;
}
