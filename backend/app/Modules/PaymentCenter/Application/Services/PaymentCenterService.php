<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\DTO\CreatePaymentOrderDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackDto;
use App\Modules\PaymentCenter\Domain\DTO\PaymentResultDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentCallbackLog;
use App\Modules\PaymentCenter\Domain\Entities\PaymentOrder;
use App\Modules\PaymentCenter\Domain\Entities\PaymentRefund;
use App\Modules\PaymentCenter\Domain\Entities\PaymentTransaction;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Modules\PaymentCenter\Domain\Enums\PaymentStatus;
use App\Modules\PaymentCenter\Domain\Exceptions\DuplicateCallbackException;
use App\Modules\PaymentCenter\Domain\Exceptions\PaymentAmountMismatchException;
use App\Modules\PaymentCenter\Domain\Exceptions\PaymentFailedException;
use App\Modules\PaymentCenter\Domain\Exceptions\PaymentStateException;
use App\Modules\PaymentCenter\Domain\Exceptions\SignatureVerificationFailedException;
use App\Modules\PaymentCenter\Domain\Gateways\MoneyChannelGatewayInterface;
use App\Modules\PaymentCenter\Domain\Gateways\WriteOffChannelGatewayInterface;
use App\Modules\PaymentCenter\Infrastructure\Gateways\BalanceGateway;
use App\Modules\PaymentCenter\Infrastructure\Gateways\BenefitCouponGateway;
use App\Modules\PaymentCenter\Infrastructure\Gateways\CashGateway;
use App\Modules\PaymentCenter\Infrastructure\Gateways\DouyinVoucherGateway;
use App\Modules\PaymentCenter\Infrastructure\Gateways\FuyouGateway;
use App\Modules\PaymentCenter\Infrastructure\Gateways\HuifuGateway;
use App\Modules\PaymentCenter\Infrastructure\Gateways\MeituanVoucherGateway;
use App\Modules\PaymentCenter\Infrastructure\Gateways\WechatGateway;
use App\Modules\PaymentCenter\Repository\PaymentChannelConfigRepositoryInterface;
use App\Shared\ValueObjects\Money;
use DateTimeImmutable;

class PaymentCenterService
{
    /**
     * @param list<MoneyChannelGatewayInterface>|null $moneyGateways
     * @param list<WriteOffChannelGatewayInterface>|null $writeOffGateways
     */
    public function __construct(
        private readonly ?PaymentChannelConfigRepositoryInterface $configRepository = null,
        private readonly ?array $moneyGateways = null,
        private readonly ?array $writeOffGateways = null,
    ) {
    }

    public function createPaymentOrder(CreatePaymentOrderDto $dto): PaymentOrder
    {
        return new PaymentOrder(
            id: null,
            paymentOrderNo: $dto->paymentOrderNo,
            businessNo: $dto->businessNo,
            scene: $dto->scene,
            status: PaymentStatus::PENDING,
            requestedAmount: $dto->amount,
            paidAmount: Money::zero($dto->amount->currency),
            paymentGroupNo: $dto->paymentGroupNo,
            allowedChannels: $dto->allowedChannels,
            createdAt: new DateTimeImmutable(),
            updatedAt: new DateTimeImmutable(),
            metadata: $dto->metadata + [
                'subject' => $dto->subject,
                'description' => $dto->description,
                'payer_id' => $dto->payerId,
            ],
        );
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function createTransaction(
        PaymentOrder $order,
        PaymentChannel $channel,
        array $metadata = [],
    ): PaymentTransaction {
        return new PaymentTransaction(
            id: null,
            paymentTransactionNo: sprintf('PTX-%s-%s', $order->paymentOrderNo, strtoupper(substr(md5($channel->value), 0, 6))),
            paymentOrderNo: $order->paymentOrderNo,
            businessNo: $order->businessNo,
            scene: $order->scene,
            channel: $channel,
            status: PaymentStatus::PENDING,
            requestedAmount: $order->requestedAmount,
            paidAmount: Money::zero($order->requestedAmount->currency),
            createdAt: new DateTimeImmutable(),
            metadata: $metadata + [
                'payment_group_no' => $order->paymentGroupNo,
            ],
        );
    }

    public function markPaid(PaymentOrder $order, PaymentResultDto $result): PaymentOrder
    {
        if (! $result->successful || $result->status !== PaymentStatus::PAID) {
            throw new PaymentFailedException('Payment result is not successful, markPaid rejected.');
        }

        if ($result->paidAmount->isNegative()) {
            throw new PaymentAmountMismatchException('Paid amount must not be negative.');
        }

        return $order->markPaid(
            $result->paidAmount,
            $result->channel,
            $result->transactionNo,
        );
    }

    public function createRefund(
        PaymentOrder $order,
        PaymentScene $refundScene,
        Money $amount,
        ?string $reason = null,
    ): PaymentRefund {
        if (! $refundScene->isRefundScene()) {
            throw new PaymentStateException('createRefund requires a refund scene.');
        }

        if ($amount->isNegative()) {
            throw new PaymentAmountMismatchException('Refund amount must not be negative.');
        }

        if ($amount->minor > $order->paidAmount->minor) {
            throw new PaymentAmountMismatchException('Refund amount cannot exceed paid amount.');
        }

        return new PaymentRefund(
            id: null,
            paymentRefundNo: sprintf('PRF-%s', $order->paymentOrderNo),
            paymentOrderNo: $order->paymentOrderNo,
            businessNo: $order->businessNo,
            scene: $refundScene,
            status: PaymentStatus::REFUNDING,
            amount: $amount,
            channel: $order->paidChannel,
            reason: $reason,
            createdAt: new DateTimeImmutable(),
            metadata: [
                'payment_group_no' => $order->paymentGroupNo,
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function publishPaymentSucceeded(PaymentOrder $order): array
    {
        return [
            'module' => 'PaymentCenter',
            'action' => 'publish_payment_succeeded',
            'status' => 'placeholder',
            'event' => 'payment.succeeded',
            'payment_order_no' => $order->paymentOrderNo,
            'business_no' => $order->businessNo,
            'scene' => $order->scene->value,
            'payment_group_no' => $order->paymentGroupNo,
        ];
    }

    public function createCallbackLog(PaymentCallbackDto $dto): PaymentCallbackLog
    {
        if (! $this->verifyCallback($dto)) {
            throw new SignatureVerificationFailedException('Payment callback signature verification failed.');
        }

        return new PaymentCallbackLog(
            id: null,
            callbackNo: $dto->callbackNo,
            channel: $dto->channel,
            payload: $dto->payload,
            signatureVerified: true,
            receivedAt: $dto->receivedAt,
            paymentOrderNo: $dto->paymentOrderNo,
            businessNo: $dto->businessNo,
            scene: $dto->scene,
            paymentGroupNo: $dto->paymentGroupNo,
            metadata: $dto->metadata,
        );
    }

    public function assertNoDuplicateCallback(?PaymentCallbackLog $existingLog): void
    {
        if ($existingLog !== null) {
            throw new DuplicateCallbackException('Duplicate callback detected.');
        }
    }

    public function verifyCallback(PaymentCallbackDto $dto): bool
    {
        $gateway = $dto->channel->isMoneyChannel()
            ? $this->resolveMoneyGateway($dto->channel)
            : $this->resolveWriteOffGateway($dto->channel);

        return $gateway->verifySignature($dto);
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        return [
            'module' => 'PaymentCenter',
            'status' => 'placeholder',
            'money_gateways' => array_map(
                static fn (MoneyChannelGatewayInterface $gateway): string => $gateway->channelCode()->value,
                $this->moneyGateways(),
            ),
            'writeoff_gateways' => array_map(
                static fn (WriteOffChannelGatewayInterface $gateway): string => $gateway->channelCode()->value,
                $this->writeOffGateways(),
            ),
            'config_reader' => $this->configRepository !== null ? $this->configRepository::class : null,
            'message' => 'PaymentCenter skeleton is ready for later payment filling without changing old business flows.',
        ];
    }

    /**
     * @return list<MoneyChannelGatewayInterface>
     */
    private function moneyGateways(): array
    {
        return $this->moneyGateways ?? [
            new HuifuGateway($this->configRepository),
            new WechatGateway($this->configRepository),
            new FuyouGateway($this->configRepository),
            new BalanceGateway($this->configRepository),
            new CashGateway($this->configRepository),
        ];
    }

    /**
     * @return list<WriteOffChannelGatewayInterface>
     */
    private function writeOffGateways(): array
    {
        return $this->writeOffGateways ?? [
            new DouyinVoucherGateway($this->configRepository),
            new MeituanVoucherGateway($this->configRepository),
            new BenefitCouponGateway($this->configRepository),
        ];
    }

    private function resolveMoneyGateway(PaymentChannel $channel): MoneyChannelGatewayInterface
    {
        foreach ($this->moneyGateways() as $gateway) {
            if ($gateway->channelCode() === $channel) {
                return $gateway;
            }
        }

        throw new PaymentStateException(sprintf('Money gateway "%s" is not configured.', $channel->value));
    }

    private function resolveWriteOffGateway(PaymentChannel $channel): WriteOffChannelGatewayInterface
    {
        foreach ($this->writeOffGateways() as $gateway) {
            if ($gateway->channelCode() === $channel) {
                return $gateway;
            }
        }

        throw new PaymentStateException(sprintf('Write-off gateway "%s" is not configured.', $channel->value));
    }
}
