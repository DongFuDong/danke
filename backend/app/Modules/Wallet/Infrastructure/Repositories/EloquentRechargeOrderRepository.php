<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Infrastructure\Repositories;

use App\Modules\Wallet\Domain\Contracts\RechargeOrderRepositoryInterface;
use App\Modules\Wallet\Domain\DTO\RechargeOrderDto;
use App\Modules\Wallet\Domain\Enums\RechargeOrderStatus;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentRechargeOrderRepository implements RechargeOrderRepositoryInterface
{
    public function create(RechargeOrderDto $order): RechargeOrderDto
    {
        $id = (int) DB::table('recharge_orders')->insertGetId([
            'recharge_order_no' => $order->rechargeOrderNo,
            'user_id' => $order->userId,
            'franchisee_id' => $order->franchiseeId,
            'store_id' => $order->storeId,
            'recharge_plan_id' => $order->rechargePlanId,
            'pay_amount' => $order->payAmount,
            'gift_amount' => $order->giftAmount,
            'credited_total_amount' => $order->creditedTotalAmount,
            'payable_amount' => $order->payableAmount,
            'status' => $order->status->value,
            'payment_order_no' => $order->paymentOrderNo,
            'payment_transaction_no' => $order->paymentTransactionNo,
            'out_trade_no' => $order->outTradeNo,
            'paid_at' => $order->paidAt?->format('Y-m-d H:i:s'),
            'wallet_transaction_id' => $order->walletTransactionId,
            'first_recharge_applied' => $order->firstRechargeApplied,
            'legacy_order_recharge_id' => $order->legacyOrderRechargeId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new RechargeOrderDto(
            id: $id,
            rechargeOrderNo: $order->rechargeOrderNo,
            userId: $order->userId,
            franchiseeId: $order->franchiseeId,
            storeId: $order->storeId,
            payAmount: $order->payAmount,
            giftAmount: $order->giftAmount,
            creditedTotalAmount: $order->creditedTotalAmount,
            payableAmount: $order->payableAmount,
            status: $order->status,
            rechargePlanId: $order->rechargePlanId,
            paymentOrderNo: $order->paymentOrderNo,
            paymentTransactionNo: $order->paymentTransactionNo,
            outTradeNo: $order->outTradeNo,
            paidAt: $order->paidAt,
            walletTransactionId: $order->walletTransactionId,
            firstRechargeApplied: $order->firstRechargeApplied,
            legacyOrderRechargeId: $order->legacyOrderRechargeId,
        );
    }

    public function findByRechargeOrderNo(string $rechargeOrderNo): ?RechargeOrderDto
    {
        $record = DB::table('recharge_orders')
            ->where('recharge_order_no', $rechargeOrderNo)
            ->first();

        if ($record === null) {
            return null;
        }

        return $this->mapRecord($record);
    }

    public function update(RechargeOrderDto $order): RechargeOrderDto
    {
        DB::table('recharge_orders')
            ->where('id', $order->id)
            ->update([
                'status' => $order->status->value,
                'paid_at' => $order->paidAt?->format('Y-m-d H:i:s'),
                'wallet_transaction_id' => $order->walletTransactionId,
                'payment_order_no' => $order->paymentOrderNo,
                'payment_transaction_no' => $order->paymentTransactionNo,
                'out_trade_no' => $order->outTradeNo,
                'updated_at' => now(),
            ]);

        return $order;
    }

    private function mapRecord(object $record): RechargeOrderDto
    {
        return new RechargeOrderDto(
            id: (int) $record->id,
            rechargeOrderNo: (string) $record->recharge_order_no,
            userId: (int) $record->user_id,
            franchiseeId: (int) $record->franchisee_id,
            storeId: (int) $record->store_id,
            payAmount: (string) $record->pay_amount,
            giftAmount: (string) $record->gift_amount,
            creditedTotalAmount: (string) $record->credited_total_amount,
            payableAmount: (string) $record->payable_amount,
            status: RechargeOrderStatus::from((string) $record->status),
            rechargePlanId: $record->recharge_plan_id !== null ? (int) $record->recharge_plan_id : null,
            paymentOrderNo: $record->payment_order_no !== null ? (string) $record->payment_order_no : null,
            paymentTransactionNo: $record->payment_transaction_no !== null ? (string) $record->payment_transaction_no : null,
            outTradeNo: $record->out_trade_no !== null ? (string) $record->out_trade_no : null,
            paidAt: $record->paid_at !== null ? new DateTimeImmutable((string) $record->paid_at) : null,
            walletTransactionId: $record->wallet_transaction_id !== null ? (int) $record->wallet_transaction_id : null,
            firstRechargeApplied: (bool) $record->first_recharge_applied,
            legacyOrderRechargeId: $record->legacy_order_recharge_id !== null ? (int) $record->legacy_order_recharge_id : null,
        );
    }
}
