<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\DTO\PaymentReplayRequestDto;

class PaymentCallbackSyncService
{
    /**
     * @return array<string, mixed>
     */
    public function syncAsyncResult(PaymentReplayRequestDto $request): array
    {
        return [
            'service' => self::class,
            'action' => 'sync_async_result',
            'status' => 'placeholder',
            'callback_type' => $request->callbackType->value,
            'channel' => $request->channel->value,
            'payment_order_no' => $request->paymentOrderNo,
            'business_no' => $request->businessNo,
            'out_trade_no' => $request->outTradeNo,
            'out_refund_no' => $request->outRefundNo,
            'message' => 'PaymentCallbackSyncService skeleton keeps payment success/refund success truth available for async reconcile and compensation.',
        ];
    }
}
