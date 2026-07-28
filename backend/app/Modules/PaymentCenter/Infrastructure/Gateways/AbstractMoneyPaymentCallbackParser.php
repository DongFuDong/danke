<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Infrastructure\Gateways;

use App\Modules\PaymentCenter\Domain\DTO\ParsedPaymentCallbackDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackIngressDto;
use App\Modules\PaymentCenter\Domain\Enums\PaymentCallbackType;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Modules\PaymentCenter\Domain\Enums\PaymentStatus;
use App\Modules\PaymentCenter\Domain\Gateways\PaymentCallbackParserInterface;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;

abstract class AbstractMoneyPaymentCallbackParser implements PaymentCallbackParserInterface
{
    abstract public function channelCode(): PaymentChannel;

    public function parse(PaymentCallbackIngressDto $ingress): ParsedPaymentCallbackDto
    {
        $payload = $ingress->payload;
        $callbackType = $this->resolveCallbackType($payload);
        $outTradeNo = (string) ($payload['out_trade_no'] ?? $payload['mch_order_no'] ?? $payload['order_no'] ?? 'PAYMENT-UNKNOWN');
        $outRefundNo = $this->nullableString($payload['out_refund_no'] ?? $payload['refund_no'] ?? null);
        $channelTradeNo = $this->nullableString($payload['channel_trade_no'] ?? $payload['transaction_id'] ?? $payload['trade_no'] ?? null);
        $channelRefundNo = $this->nullableString($payload['channel_refund_no'] ?? $payload['refund_id'] ?? null);
        $scene = $this->resolveScene((string) ($payload['scene'] ?? PaymentScene::ORDER_CREATE->value));
        $status = $this->resolveStatus($callbackType, (string) ($payload['status'] ?? $payload['trade_status'] ?? 'success'));
        $requestedAmount = Money::fromDecimal((string) ($payload['requested_amount'] ?? $payload['total_amount'] ?? $payload['amount'] ?? '0'));
        $settledAmount = Money::fromDecimal((string) ($payload['settled_amount'] ?? $payload['receipt_amount'] ?? $payload['refund_amount'] ?? $payload['amount'] ?? '0'));
        $paymentOrderNo = (string) ($payload['payment_order_no'] ?? $payload['payment_no'] ?? $outTradeNo);
        $businessNo = (string) ($payload['business_no'] ?? $payload['attach_business_no'] ?? $outTradeNo);
        $occurredAt = $this->resolveOccurredAt($payload);
        $paymentGroupNo = $this->nullableString($payload['payment_group_no'] ?? null);
        $signature = $this->nullableString($payload['signature'] ?? $payload['sign'] ?? null);

        return new ParsedPaymentCallbackDto(
            callbackNo: (string) ($payload['callback_no'] ?? sprintf(
                'PCB-%s-%s',
                strtoupper(substr(md5($this->channelCode()->value . $outTradeNo . ($channelTradeNo ?? $channelRefundNo ?? '')), 0, 10)),
                strtoupper(substr(md5(json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}'), 0, 6))
            )),
            channel: $this->channelCode(),
            callbackType: $callbackType,
            outTradeNo: $outTradeNo,
            outRefundNo: $outRefundNo,
            channelTradeNo: $channelTradeNo,
            channelRefundNo: $channelRefundNo,
            paymentOrderNo: $paymentOrderNo,
            businessNo: $businessNo,
            scene: $scene,
            status: $status,
            requestedAmount: $requestedAmount,
            settledAmount: $settledAmount,
            occurredAt: $occurredAt,
            rawPayload: $payload,
            parsedPayload: [
                'channel' => $this->channelCode()->value,
                'callback_type' => $callbackType->value,
                'out_trade_no' => $outTradeNo,
                'out_refund_no' => $outRefundNo,
                'channel_trade_no' => $channelTradeNo,
                'channel_refund_no' => $channelRefundNo,
                'status' => $status->value,
            ],
            signature: $signature,
            paymentGroupNo: $paymentGroupNo,
            successful: in_array($status, [PaymentStatus::PAID, PaymentStatus::REFUNDED], true),
            metadata: [
                'legacy_bridge' => $ingress->legacyBridge,
                'bridge_source' => $ingress->bridgeSource,
                'headers' => $ingress->headers,
                'query' => $ingress->query,
                'route_context' => $ingress->routeContext,
                'raw_body' => $ingress->rawBody,
            ],
        );
    }

    protected function resolveCallbackType(array $payload): PaymentCallbackType
    {
        $hint = strtolower((string) ($payload['callback_type'] ?? $payload['notify_type'] ?? 'payment'));

        if (str_contains($hint, 'refund')) {
            return PaymentCallbackType::REFUND;
        }

        return PaymentCallbackType::PAYMENT;
    }

    protected function resolveScene(string $scene): PaymentScene
    {
        return PaymentScene::tryFrom(strtolower($scene)) ?? PaymentScene::ORDER_CREATE;
    }

    protected function resolveStatus(PaymentCallbackType $callbackType, string $status): PaymentStatus
    {
        $status = strtolower($status);

        if ($callbackType === PaymentCallbackType::REFUND) {
            return in_array($status, ['success', 'succeeded', 'refunded'], true)
                ? PaymentStatus::REFUNDED
                : PaymentStatus::REFUNDING;
        }

        return in_array($status, ['success', 'succeeded', 'paid'], true)
            ? PaymentStatus::PAID
            : PaymentStatus::PENDING;
    }

    protected function resolveOccurredAt(array $payload): DateTimeImmutable
    {
        $value = $payload['occurred_at']
            ?? $payload['success_time']
            ?? $payload['notify_time']
            ?? null;

        if (is_string($value) && trim($value) !== '') {
            return new DateTimeImmutable($value);
        }

        return new DateTimeImmutable();
    }

    protected function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
