<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\DTO\ParsedPaymentCallbackDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackProcessingResultDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentCallbackLog;
use App\Modules\PaymentCenter\Domain\Enums\PaymentCompensationStatus;
use App\Modules\PaymentCenter\Domain\Enums\PaymentProcessStage;
use App\Modules\PaymentCenter\Repository\PaymentCallbackLogRepositoryInterface;
use DateTimeImmutable;

class PaymentCallbackLogService
{
    public function __construct(
        private readonly ?PaymentCallbackLogRepositoryInterface $repository = null,
    ) {
    }

    public function createIngressLog(ParsedPaymentCallbackDto $callback): PaymentCallbackLog
    {
        $log = $this->buildLog(
            callback: $callback,
            processStage: PaymentProcessStage::INGRESSED,
            result: null,
        );

        return $this->save($log);
    }

    public function markProcessed(
        ParsedPaymentCallbackDto $callback,
        PaymentCallbackProcessingResultDto $result,
        int $retryCount = 0,
    ): PaymentCallbackLog {
        $log = $this->buildLog(
            callback: $callback,
            processStage: $result->processStage,
            result: $result,
            retryCount: $retryCount,
        );

        return $this->save($log);
    }

    private function buildLog(
        ParsedPaymentCallbackDto $callback,
        PaymentProcessStage $processStage,
        ?PaymentCallbackProcessingResultDto $result,
        int $retryCount = 0,
    ): PaymentCallbackLog {
        return new PaymentCallbackLog(
            id: null,
            callbackNo: $callback->callbackNo,
            channel: $callback->channel,
            payload: $callback->rawPayload,
            signatureVerified: $result === null ? false : in_array('signature', $result->validationSteps, true),
            receivedAt: $callback->occurredAt,
            paymentOrderNo: $callback->paymentOrderNo,
            businessNo: $callback->businessNo,
            scene: $callback->scene,
            paymentGroupNo: $callback->paymentGroupNo,
            outTradeNo: $callback->outTradeNo,
            outRefundNo: $callback->outRefundNo,
            channelTradeNo: $callback->channelTradeNo,
            channelRefundNo: $callback->channelRefundNo,
            callbackType: $callback->callbackType->value,
            processStage: $processStage->value,
            retryCount: $retryCount,
            needsReconcile: $result?->needsReconcile ?? false,
            needsManualAction: $result?->needsManualAction ?? false,
            compensationStatus: $result?->compensationStatus->value ?? PaymentCompensationStatus::NOT_REQUIRED->value,
            parsedPayload: $callback->parsedPayload,
            processingResult: $result?->toArray(),
            processedAt: $result !== null ? new DateTimeImmutable() : null,
            metadata: $callback->metadata,
        );
    }

    private function save(PaymentCallbackLog $log): PaymentCallbackLog
    {
        return $this->repository?->save($log) ?? $log;
    }
}
