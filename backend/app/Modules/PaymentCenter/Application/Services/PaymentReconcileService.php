<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\DTO\PaymentReconcileRequestDto;

class PaymentReconcileService
{
    /**
     * @return array<string, mixed>
     */
    public function queue(PaymentReconcileRequestDto $request): array
    {
        return [
            'service' => self::class,
            'action' => 'queue_reconcile',
            'status' => 'placeholder',
            'channel' => $request->channel->value,
            'payment_order_no' => $request->paymentOrderNo,
            'out_trade_no' => $request->outTradeNo,
            'out_refund_no' => $request->outRefundNo,
            'channel_trade_no' => $request->channelTradeNo,
            'channel_refund_no' => $request->channelRefundNo,
            'manual' => $request->manual,
            'scheduled' => $request->scheduled,
            'message' => 'PaymentReconcileService skeleton queues async reconcile and compensation only.',
        ];
    }
}
