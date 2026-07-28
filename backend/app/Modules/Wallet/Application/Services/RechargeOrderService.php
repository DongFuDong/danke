<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Application\Services;

use App\Modules\Payment\Domain\DTO\PaymentQueryDto;
use App\Modules\Payment\Domain\DTO\PaymentRequestDto;
use App\Modules\Payment\Domain\DTO\PaymentResultDto;
use App\Modules\Payment\Domain\Gateways\MoneyChannelGateway;
use App\Modules\Wallet\Domain\Contracts\RechargeOrderRepositoryInterface;
use App\Modules\Wallet\Domain\DTO\RechargeOrderDto;
use App\Modules\Wallet\Domain\DTO\WalletTransactionRequestDto;
use App\Modules\Wallet\Domain\Enums\RechargeOrderStatus;
use App\Modules\Wallet\Domain\Enums\WalletTransactionType;
use DateTimeImmutable;
use InvalidArgumentException;

class RechargeOrderService
{
    public function __construct(
        private readonly RechargeOrderRepositoryInterface $rechargeOrderRepository,
        private readonly WalletTransactionService $walletTransactionService,
        private readonly MoneyChannelGateway $paymentGateway,
    ) {
    }

    public function createRechargeOrder(
        int $userId,
        int $franchiseeId,
        int $storeId,
        string $payAmount,
        string $giftAmount = '0.00',
        ?int $rechargePlanId = null,
    ): RechargeOrderDto {
        $orderNo = $this->generateRechargeOrderNo($userId, $franchiseeId);

        return $this->rechargeOrderRepository->create(
            new RechargeOrderDto(
                id: null,
                rechargeOrderNo: $orderNo,
                userId: $userId,
                franchiseeId: $franchiseeId,
                storeId: $storeId,
                payAmount: $payAmount,
                giftAmount: $giftAmount,
                creditedTotalAmount: $this->formatAmount(
                    $this->toCents($payAmount) + $this->toCents($giftAmount)
                ),
                payableAmount: $payAmount,
                status: RechargeOrderStatus::WAIT_PAY,
                rechargePlanId: $rechargePlanId,
                paymentOrderNo: sprintf('PAY-%s', $orderNo),
                paymentTransactionNo: sprintf('TXN-%s', $orderNo),
                outTradeNo: sprintf('OUT-%s', $orderNo),
            )
        );
    }

    public function requestPayment(string $rechargeOrderNo): PaymentResultDto
    {
        $order = $this->requireOrder($rechargeOrderNo);

        return $this->paymentGateway->createPayment(
            new PaymentRequestDto(
                paymentOrderNo: $order->paymentOrderNo ?? sprintf('PAY-%s', $order->rechargeOrderNo),
                transactionNo: $order->paymentTransactionNo ?? sprintf('TXN-%s', $order->rechargeOrderNo),
                outTradeNo: $order->outTradeNo ?? sprintf('OUT-%s', $order->rechargeOrderNo),
                amount: $order->payableAmount,
                scene: 'RECHARGE_ORDER',
                subject: 'Wallet recharge',
                description: sprintf('Recharge order %s', $order->rechargeOrderNo),
                metadata: [
                    'recharge_order_no' => $order->rechargeOrderNo,
                ],
            )
        );
    }

    public function confirmPaid(string $rechargeOrderNo): RechargeOrderDto
    {
        $order = $this->requireOrder($rechargeOrderNo);

        if ($order->status === RechargeOrderStatus::PAID) {
            return $order;
        }

        $paymentResult = $this->paymentGateway->queryPayment(
            new PaymentQueryDto(
                paymentOrderNo: $order->paymentOrderNo,
                transactionNo: $order->paymentTransactionNo,
                outTradeNo: $order->outTradeNo,
                metadata: [
                    'recharge_order_no' => $order->rechargeOrderNo,
                ],
            )
        );

        if (! $paymentResult->successful || $paymentResult->status !== PaymentResultDto::STATUS_SUCCEEDED) {
            throw new InvalidArgumentException(sprintf(
                'Recharge order "%s" payment is not successful yet.',
                $order->rechargeOrderNo,
            ));
        }

        $walletTransaction = $this->walletTransactionService->record(
            new WalletTransactionRequestDto(
                transactionNo: sprintf('WALLET-TXN-%s', $order->rechargeOrderNo),
                userId: $order->userId,
                franchiseeId: $order->franchiseeId,
                transactionType: WalletTransactionType::RECHARGE,
                principalAmount: $order->payAmount,
                giftAmount: $order->giftAmount,
                storeId: $order->storeId,
                sourceModule: 'payment',
                sourceType: 'recharge_order',
                sourceId: $order->rechargeOrderNo,
                idempotencyKey: sprintf('recharge-paid:%s', $order->rechargeOrderNo),
                operatorType: 'system',
                remark: 'Recharge paid through payment gateway.',
                occurredAt: new DateTimeImmutable(),
            )
        );

        $paid = new RechargeOrderDto(
            id: $order->id,
            rechargeOrderNo: $order->rechargeOrderNo,
            userId: $order->userId,
            franchiseeId: $order->franchiseeId,
            storeId: $order->storeId,
            payAmount: $order->payAmount,
            giftAmount: $order->giftAmount,
            creditedTotalAmount: $order->creditedTotalAmount,
            payableAmount: $order->payableAmount,
            status: RechargeOrderStatus::PAID,
            rechargePlanId: $order->rechargePlanId,
            paymentOrderNo: $order->paymentOrderNo,
            paymentTransactionNo: $order->paymentTransactionNo,
            outTradeNo: $order->outTradeNo,
            paidAt: new DateTimeImmutable(),
            walletTransactionId: $walletTransaction->id,
            firstRechargeApplied: $order->firstRechargeApplied,
            legacyOrderRechargeId: $order->legacyOrderRechargeId,
        );

        return $this->rechargeOrderRepository->update($paid);
    }

    private function requireOrder(string $rechargeOrderNo): RechargeOrderDto
    {
        $order = $this->rechargeOrderRepository->findByRechargeOrderNo(
            $rechargeOrderNo
        );

        if ($order === null) {
            throw new InvalidArgumentException(sprintf(
                'Recharge order "%s" does not exist.',
                $rechargeOrderNo,
            ));
        }

        return $order;
    }

    private function generateRechargeOrderNo(int $userId, int $franchiseeId): string
    {
        return sprintf(
            'RCG-%d-%d-%s',
            $userId,
            $franchiseeId,
            date('YmdHis')
        );
    }

    private function toCents(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function formatAmount(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
