<?php

declare(strict_types=1);

namespace App\Shared\Support\Idempotency;

use App\Shared\Support\Idempotency\Contracts\IdempotencyRecordRepositoryInterface;
use App\Shared\Support\Idempotency\DTO\IdempotencyExecutionResultDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyRecordDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyRequestDto;
use App\Shared\Support\Idempotency\DTO\IdempotencyResponseDto;
use App\Shared\Support\Idempotency\Exceptions\DuplicateIdempotencyRecordException;
use App\Shared\Support\Idempotency\Exceptions\IdempotencyConflictException;
use RuntimeException;
use Throwable;

class IdempotencyService
{
    /**
     * @var callable(): \DateTimeImmutable
     */
    private $nowResolver;

    public function __construct(
        private readonly IdempotencyRecordRepositoryInterface $repository,
        ?callable $nowResolver = null,
    ) {
        $this->nowResolver = $nowResolver ?? static fn (): \DateTimeImmutable => new \DateTimeImmutable();
    }

    /**
     * @param  callable(): IdempotencyResponseDto  $operation
     */
    public function execute(
        IdempotencyRequestDto $request,
        callable $operation,
    ): IdempotencyExecutionResultDto {
        $now = $this->now();
        $lockedUntil = $now->modify(sprintf('+%d seconds', $request->lockSeconds));

        $record = $this->repository->find($request->scope, $request->idempotencyKey);

        if ($record === null) {
            try {
                $this->repository->createProcessing($this->processingRecord($request, $lockedUntil));

                return $this->runOperation($request, $operation);
            } catch (DuplicateIdempotencyRecordException) {
                $record = $this->repository->find($request->scope, $request->idempotencyKey);
            }
        }

        if ($record === null) {
            throw new RuntimeException('Unable to load idempotency record after duplicate detection.');
        }

        $this->assertSameRequest($record, $request);

        if ($record->status === IdempotencyStatus::SUCCEEDED) {
            return new IdempotencyExecutionResultDto(
                status: $record->status,
                wasExecuted: false,
                wasReplayed: true,
                responseCode: $record->responseCode,
                responseBody: $record->responseBody,
            );
        }

        if ($record->status === IdempotencyStatus::PROCESSING
            && $record->lockedUntil !== null
            && $record->lockedUntil > $now) {
            return new IdempotencyExecutionResultDto(
                status: $record->status,
                wasExecuted: false,
                wasReplayed: false,
                responseCode: $record->responseCode,
                responseBody: $record->responseBody,
            );
        }

        $claimed = $this->repository->refreshProcessing(
            scope: $request->scope,
            idempotencyKey: $request->idempotencyKey,
            requestHash: $request->requestHash,
            lockedUntil: $lockedUntil,
        );

        if (! $claimed) {
            $latest = $this->repository->find($request->scope, $request->idempotencyKey);

            if ($latest !== null) {
                $this->assertSameRequest($latest, $request);

                if ($latest->status === IdempotencyStatus::SUCCEEDED) {
                    return new IdempotencyExecutionResultDto(
                        status: $latest->status,
                        wasExecuted: false,
                        wasReplayed: true,
                        responseCode: $latest->responseCode,
                        responseBody: $latest->responseBody,
                    );
                }

                if ($latest->status === IdempotencyStatus::PROCESSING
                    && $latest->lockedUntil !== null
                    && $latest->lockedUntil > $now) {
                    return new IdempotencyExecutionResultDto(
                        status: $latest->status,
                        wasExecuted: false,
                        wasReplayed: false,
                        responseCode: $latest->responseCode,
                        responseBody: $latest->responseBody,
                    );
                }
            }

            throw new RuntimeException('Unable to claim idempotency record for execution.');
        }

        return $this->runOperation($request, $operation);
    }

    private function runOperation(
        IdempotencyRequestDto $request,
        callable $operation,
    ): IdempotencyExecutionResultDto {
        try {
            $response = $operation();

            $finishedAt = $this->now();
            $this->repository->markSucceeded(
                scope: $request->scope,
                idempotencyKey: $request->idempotencyKey,
                responseCode: $response->responseCode,
                responseBody: $response->responseBody,
                finishedAt: $finishedAt,
            );

            return new IdempotencyExecutionResultDto(
                status: IdempotencyStatus::SUCCEEDED,
                wasExecuted: true,
                wasReplayed: false,
                responseCode: $response->responseCode,
                responseBody: $response->responseBody,
            );
        } catch (Throwable $throwable) {
            $this->repository->markFailed(
                scope: $request->scope,
                idempotencyKey: $request->idempotencyKey,
                responseCode: $this->resolveFailureCode($throwable),
                responseBody: ['message' => $throwable->getMessage()],
                finishedAt: $this->now(),
            );

            throw $throwable;
        }
    }

    private function processingRecord(
        IdempotencyRequestDto $request,
        \DateTimeImmutable $lockedUntil,
    ): IdempotencyRecordDto {
        return new IdempotencyRecordDto(
            idempotencyKey: $request->idempotencyKey,
            scope: $request->scope,
            actorType: $request->actorType,
            actorId: $request->actorId,
            businessType: $request->businessType,
            businessId: $request->businessId,
            requestHash: $request->requestHash,
            status: IdempotencyStatus::PROCESSING,
            lockedUntil: $lockedUntil,
        );
    }

    private function assertSameRequest(
        IdempotencyRecordDto $record,
        IdempotencyRequestDto $request,
    ): void {
        if ($record->requestHash !== $request->requestHash) {
            throw IdempotencyConflictException::forMismatchedRequest(
                scope: $request->scope,
                idempotencyKey: $request->idempotencyKey,
            );
        }
    }

    private function now(): \DateTimeImmutable
    {
        return ($this->nowResolver)();
    }

    private function resolveFailureCode(Throwable $throwable): int
    {
        return $throwable->getCode() > 0 ? $throwable->getCode() : 500;
    }
}
