<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Application\Services;

use App\Modules\PaymentCenter\Application\Services\PaymentCompensationCommandService;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackReplayService;
use App\Modules\PaymentCenter\Domain\Enums\PaymentCallbackType;
use App\Modules\PaymentCenter\Domain\DTO\PaymentReconcileRequestDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentReplayRequestDto;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\Reconciliation\Domain\DTO\ReconciliationReplayRequestDto;

class SupplementaryReplayService
{
    public function __construct(
        private readonly PaymentCompensationCommandService $compensationCommandService,
        private readonly PaymentCallbackReplayService $paymentCallbackReplayService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function replay(ReconciliationReplayRequestDto $request): array
    {
        return match ($request->replayType) {
            'missing_projection' => $this->replayMissingProjection((string) $request->paymentOrderNo),
            default => $this->replayMissingLocalFact(
                channelTradeNo: $request->channelTradeNo,
                paymentOrderNo: $request->paymentOrderNo,
                refundTransactionNo: $request->refundTransactionNo,
            ),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function replayMissingLocalFact(?string $channelTradeNo = null, ?string $paymentOrderNo = null, ?string $refundTransactionNo = null): array
    {
        return $this->compensationCommandService->manualReplay(new PaymentReconcileRequestDto(
            channel: PaymentChannel::WECHAT,
            paymentOrderNo: $paymentOrderNo,
            channelTradeNo: $channelTradeNo,
            outRefundNo: $refundTransactionNo,
            manual: true,
            metadata: ['reason' => 'missing_local_fact'],
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function replayMissingProjection(string $paymentOrderNo): array
    {
        return $this->paymentCallbackReplayService->replay(new PaymentReplayRequestDto(
            callbackType: PaymentCallbackType::PAYMENT,
            channel: PaymentChannel::WECHAT,
            paymentOrderNo: $paymentOrderNo,
            businessNo: 'projection-replay',
            outTradeNo: 'projection-replay',
            metadata: ['reason' => 'projection_missing'],
        ));
    }
}
