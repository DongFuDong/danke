<?php

declare(strict_types=1);

namespace Tests\Unit\Shared\Support\Idempotency;

use App\Shared\Support\Idempotency\DTO\IdempotencyRecordDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyRequestDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyResponseDto;
use App\Shared\Support\Idempotency\Exceptions\IdempotencyConflictException;
use App\Shared\Support\Idempotency\IdempotencyService;
use App\Shared\Support\Idempotency\IdempotencyStatus;
use PHPUnit\Framework\TestCase;

class IdempotencyServiceTest extends TestCase
{
    public function test_same_idempotency_key_executes_only_once(): void
    {
        $repository = new InMemoryIdempotencyRecordRepository();
        $service = new IdempotencyService($repository);
        $request = IdempotencyRequestDto::fromPayload(
            idempotencyKey: 'payment:callback:wx:1001:2001',
            scope: 'payment_callback',
            payload: ['amount' => '100.00', 'out_trade_no' => '1001'],
            actorType: 'callback',
        );

        $executionCount = 0;

        $first = $service->execute($request, function () use (&$executionCount): IdempotencyResponseDto {
            $executionCount++;

            return new IdempotencyResponseDto(
                responseCode: 0,
                responseBody: ['message' => 'processed'],
            );
        });

        $second = $service->execute($request, function () use (&$executionCount): IdempotencyResponseDto {
            $executionCount++;

            return new IdempotencyResponseDto(
                responseCode: 0,
                responseBody: ['message' => 'processed again'],
            );
        });

        $this->assertSame(1, $executionCount);
        $this->assertTrue($first->wasExecuted);
        $this->assertFalse($first->wasReplayed);
        $this->assertFalse($second->wasExecuted);
        $this->assertTrue($second->wasReplayed);
        $this->assertSame(['message' => 'processed'], $second->responseBody);
    }

    public function test_same_key_with_different_payload_throws_conflict(): void
    {
        $repository = new InMemoryIdempotencyRecordRepository();
        $service = new IdempotencyService($repository);

        $firstRequest = IdempotencyRequestDto::fromPayload(
            idempotencyKey: 'payment:callback:wx:1001:2001',
            scope: 'payment_callback',
            payload: ['amount' => '100.00'],
            actorType: 'callback',
        );

        $service->execute($firstRequest, fn (): IdempotencyResponseDto => new IdempotencyResponseDto(
            responseCode: 0,
            responseBody: ['message' => 'ok'],
        ));

        $secondRequest = IdempotencyRequestDto::fromPayload(
            idempotencyKey: 'payment:callback:wx:1001:2001',
            scope: 'payment_callback',
            payload: ['amount' => '120.00'],
            actorType: 'callback',
        );

        $this->expectException(IdempotencyConflictException::class);

        $service->execute($secondRequest, fn (): IdempotencyResponseDto => new IdempotencyResponseDto(
            responseCode: 0,
            responseBody: ['message' => 'unexpected'],
        ));
    }

    public function test_processing_request_returns_processing_without_second_execution(): void
    {
        $clock = new MutableClock(new \DateTimeImmutable('2026-06-02 12:00:00'));
        $repository = new InMemoryIdempotencyRecordRepository();
        $service = new IdempotencyService($repository, $clock(...));

        $request = IdempotencyRequestDto::fromPayload(
            idempotencyKey: 'booking:create:1',
            scope: 'booking_create',
            payload: ['room_id' => 101],
            lockSeconds: 30,
        );

        $repository->createProcessing(new IdempotencyRecordDto(
            idempotencyKey: $request->idempotencyKey,
            scope: $request->scope,
            actorType: $request->actorType,
            actorId: $request->actorId,
            businessType: $request->businessType,
            businessId: $request->businessId,
            requestHash: $request->requestHash,
            status: IdempotencyStatus::PROCESSING,
            lockedUntil: new \DateTimeImmutable('2026-06-02 12:00:10'),
        ));

        $result = $service->execute($request, fn (): IdempotencyResponseDto => new IdempotencyResponseDto(
            responseCode: 0,
            responseBody: ['message' => 'should not run'],
        ));

        $this->assertSame(IdempotencyStatus::PROCESSING, $result->status);
        $this->assertFalse($result->wasExecuted);
        $this->assertFalse($result->wasReplayed);
    }
}
