<?php

declare(strict_types=1);

namespace App\Modules\Payment\Domain\Contracts;

use App\Modules\Payment\Domain\Entities\RefundTransaction;

interface RefundTransactionRepository
{
    public function findByRefundTransactionNo(string $refundTransactionNo): ?RefundTransaction;

    public function findByRefundNo(string $refundNo): ?RefundTransaction;

    public function findLatestByOrderNo(string $orderNo): ?RefundTransaction;

    public function save(RefundTransaction $transaction): RefundTransaction;
}
