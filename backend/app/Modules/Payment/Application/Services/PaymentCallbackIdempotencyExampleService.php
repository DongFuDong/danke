<?php

declare(strict_types=1);

namespace App\Modules\Payment\Application\Services;

use App\Shared\Support\Idempotency\DTO\IdempotencyExecutionResultDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyRequestDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyResponseDto;
use App\Shared\Support\Idempotency\IdempotencyService;

class PaymentCallbackIdempotencyExampleService
{
    public function __construct(
        private readonly IdempotencyService $idempotencyService,
    ) {
    }

    /**
     * @param  callable(): IdempotencyResponseDto  $processor
     */
    public function handlePaymentCallback(
        string $channel,
        string $outTradeNo,
        string $channelTradeNo,
        array $payload,
        callable $processor,
    ): IdempotencyExecutionResultDto {
        $callbackIdentity = sprintf(
            '%s:payment:%s:%s',
            $channel,
            $outTradeNo,
            $channelTradeNo
        );

        $request = IdempotencyRequestDto::fromPayload(
            idempotencyKey: $callbackIdentity,
            scope: 'payment_callback',
            payload: $payload,
            actorType: 'callback',
            businessType: 'payment_callback',
            lockSeconds: 30,
        );

        return $this->idempotencyService->execute($request, $processor);
    }
}
