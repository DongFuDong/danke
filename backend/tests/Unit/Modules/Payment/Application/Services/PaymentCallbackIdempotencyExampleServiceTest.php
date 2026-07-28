<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Payment\Application\Services;

use App\Modules\Payment\Application\Services\PaymentCallbackIdempotencyExampleService;
use App\Shared\Support\Idempotency\DTO\IdempotencyResponseDto;
use App\Shared\Support\Idempotency\IdempotencyService;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Shared\Support\Idempotency\InMemoryIdempotencyRecordRepository;

class PaymentCallbackIdempotencyExampleServiceTest extends TestCase
{
    public function test_duplicate_payment_callback_is_processed_only_once(): void
    {
        $service = new PaymentCallbackIdempotencyExampleService(
            new IdempotencyService(new InMemoryIdempotencyRecordRepository())
        );

        $processed = 0;
        $payload = [
            'out_trade_no' => 'ORDER1001',
            'channel_trade_no' => 'WX9988',
            'amount' => '100.00',
        ];

        $first = $service->handlePaymentCallback(
            channel: 'wechat',
            outTradeNo: 'ORDER1001',
            channelTradeNo: 'WX9988',
            payload: $payload,
            processor: function () use (&$processed): IdempotencyResponseDto {
                $processed++;

                return new IdempotencyResponseDto(
                    responseCode: 0,
                    responseBody: ['message' => 'payment confirmed'],
                );
            }
        );

        $second = $service->handlePaymentCallback(
            channel: 'wechat',
            outTradeNo: 'ORDER1001',
            channelTradeNo: 'WX9988',
            payload: $payload,
            processor: function () use (&$processed): IdempotencyResponseDto {
                $processed++;

                return new IdempotencyResponseDto(
                    responseCode: 0,
                    responseBody: ['message' => 'should not happen'],
                );
            }
        );

        $this->assertSame(1, $processed);
        $this->assertTrue($first->wasExecuted);
        $this->assertTrue($second->wasReplayed);
        $this->assertSame(['message' => 'payment confirmed'], $second->responseBody);
    }
}
