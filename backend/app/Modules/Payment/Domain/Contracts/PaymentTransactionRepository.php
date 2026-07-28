<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\Contracts;

use App\Modules\Payment\Domain\Entities\PaymentTransaction;

interface PaymentTransactionRepository
{
    public function findByPaymentTransactionNo(string $paymentTransactionNo): ?PaymentTransaction;

    public function findByPaymentOrderNo(string $paymentOrderNo): ?PaymentTransaction;

    public function findByOutTradeNo(string $outTradeNo): ?PaymentTransaction;

    public function findLatestByOrderNo(string $orderNo): ?PaymentTransaction;

    public function findByIdempotencyKey(string $idempotencyKey): ?PaymentTransaction;

    public function save(PaymentTransaction $transaction): PaymentTransaction;
}
