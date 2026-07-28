<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackIngressDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackProcessingResultDto;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;

class LegacyCallbackBridgeService
{
    public function __construct(
        private readonly PaymentCallbackIngress $callbackIngress,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers
     * @param array<string, mixed> $query
     */
    public function bridge(
        string $source,
        PaymentChannel $channel,
        array $payload,
        array $headers = [],
        array $query = [],
        ?string $rawBody = null,
    ): PaymentCallbackProcessingResultDto {
        return $this->callbackIngress->ingress(new PaymentCallbackIngressDto(
            channel: $channel,
            payload: $payload,
            headers: $headers,
            query: $query,
            routeContext: ['bridge_source' => $source],
            rawBody: $rawBody,
            legacyBridge: true,
            bridgeSource: $source,
        ));
    }
}
