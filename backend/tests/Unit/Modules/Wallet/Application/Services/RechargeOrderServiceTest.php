<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Wallet\Application\Services;

use App\Modules\Payment\Domain\DTO\PaymentResultDto;
use App\Modules\Payment\Infrastructure\Gateways\FakePaymentGateway;
use App\Modules\Wallet\Application\Services\RechargeOrderService;
use App\Modules\Wallet\Application\Services\WalletTransactionService;
use App\Modules\Wallet\Domain\Enums\RechargeOrderStatus;
use PHPUnit\Framework\TestCase;

class RechargeOrderServiceTest extends TestCase
{
    public function test_fake_payment_gateway_recharge_flow_credits_wallet_after_payment_success(): void
    {
        $accountRepository = new InMemoryWalletAccountRepository();
        $transactionRepository = new InMemoryWalletTransactionRepository();
        $rechargeOrderRepository = new InMemoryRechargeOrderRepository();

        $walletTransactionService = new WalletTransactionService(
            $accountRepository,
            $transactionRepository,
        );

        $service = new RechargeOrderService(
            $rechargeOrderRepository,
            $walletTransactionService,
            new FakePaymentGateway(),
        );

        $order = $service->createRechargeOrder(
            userId: 301,
            franchiseeId: 401,
            storeId: 501,
            payAmount: '200.00',
            giftAmount: '50.00',
        );

        $payment = $service->requestPayment($order->rechargeOrderNo);
        $paidOrder = $service->confirmPaid($order->rechargeOrderNo);
        $account = $accountRepository->findByUserAndFranchisee(301, 401);

        $this->assertSame(PaymentResultDto::STATUS_PENDING, $payment->status);
        $this->assertSame(RechargeOrderStatus::PAID, $paidOrder->status);
        $this->assertNotNull($paidOrder->walletTransactionId);
        $this->assertNotNull($account);
        $this->assertSame('200.00', $account?->principalBalance);
        $this->assertSame('50.00', $account?->giftBalance);
        $this->assertSame('250.00', $account?->totalBalance);
        $this->assertCount(1, $transactionRepository->all());
    }
}
