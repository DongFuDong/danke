<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Infrastructure\Repositories;

use App\Modules\OrderCenter\Domain\Contracts\OrderRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderAmountSnapshot;
use App\Modules\OrderCenter\Domain\Entities\OrderAggregate;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentOrderRepository implements OrderRepository
{
    public function findByOrderNo(string $orderNo): ?OrderAggregate
    {
        $row = DB::table('orders')
            ->where('order_no', $orderNo)
            ->first();

        return $row ? $this->mapAggregate($row) : null;
    }

    public function findByBookingLockNo(string $bookingLockNo): ?OrderAggregate
    {
        $row = DB::table('orders')
            ->where('booking_lock_no', $bookingLockNo)
            ->first();

        return $row ? $this->mapAggregate($row) : null;
    }

    public function findByIdempotencyKey(string $idempotencyKey): ?OrderAggregate
    {
        $row = DB::table('orders')
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        return $row ? $this->mapAggregate($row) : null;
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<OrderAggregate>
     */
    public function search(array $filters = []): array
    {
        $query = DB::table('orders');

        if (isset($filters['store_id'])) {
            $query->where('store_id', (int) $filters['store_id']);
        }

        if (isset($filters['member_id'])) {
            $query->where('member_id', (int) $filters['member_id']);
        }

        if (isset($filters['booking_lock_no'])) {
            $query->where('booking_lock_no', (string) $filters['booking_lock_no']);
        }

        return $query
            ->orderByDesc('id')
            ->get()
            ->map(fn (object $row): OrderAggregate => $this->mapAggregate($row))
            ->all();
    }

    public function save(OrderAggregate $order): OrderAggregate
    {
        $payload = [
            'order_no' => $order->orderNo,
            'order_type' => $order->orderType,
            'status' => $order->status,
            'member_id' => $order->memberId,
            'merchant_id' => $order->merchantId,
            'store_id' => $order->storeId,
            'room_id' => $order->roomId,
            'booking_lock_no' => $order->bookingLockNo,
            'reservation_no' => $order->reservationNo,
            'source_no' => $order->sourceNo,
            'source_channel' => $order->sourceChannel,
            'idempotency_key' => $order->idempotencyKey,
            'original_amount' => $order->amountSnapshot?->originalAmount ?? '0.00',
            'final_amount' => $order->amountSnapshot?->finalAmount ?? '0.00',
            'ordered_at' => $order->createdAt?->format('Y-m-d H:i:s'),
            'paid_at' => $order->paidAt?->format('Y-m-d H:i:s'),
            'completed_at' => $order->completedAt?->format('Y-m-d H:i:s'),
            'legacy_source_table' => $order->legacySourceTable,
            'legacy_source_id' => $order->legacySourceId,
            'meta' => $order->meta !== null ? json_encode($order->meta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'updated_at' => now(),
        ];

        if ($order->id === null) {
            $payload['created_at'] = now();
            DB::table('orders')->insert($payload);

            return $this->findByOrderNo($order->orderNo) ?? $order;
        }

        DB::table('orders')
            ->where('id', $order->id)
            ->update($payload);

        return $this->findByOrderNo($order->orderNo) ?? $order;
    }

    private function mapAggregate(object $row): OrderAggregate
    {
        $snapshotRow = DB::table('order_amount_snapshots')
            ->where('order_no', (string) $row->order_no)
            ->where('snapshot_type', 'main_order')
            ->orderByDesc('id')
            ->first();

        $amountSnapshot = $snapshotRow !== null
            ? new OrderAmountSnapshot(
                snapshotType: (string) ($snapshotRow->snapshot_type ?? 'main_order'),
                sourceBillingSnapshotId: $snapshotRow->source_billing_snapshot_id !== null ? (int) $snapshotRow->source_billing_snapshot_id : null,
                originalAmount: number_format((float) ($snapshotRow->original_amount ?? $row->original_amount ?? 0), 2, '.', ''),
                listPriceAmount: number_format((float) ($snapshotRow->list_price_amount ?? $snapshotRow->original_amount ?? $row->original_amount ?? 0), 2, '.', ''),
                discountAmount: number_format((float) ($snapshotRow->discount_amount ?? 0), 2, '.', ''),
                couponAmount: number_format((float) ($snapshotRow->coupon_amount ?? 0), 2, '.', ''),
                benefitWriteoffAmount: number_format((float) ($snapshotRow->benefit_writeoff_amount ?? 0), 2, '.', ''),
                freeDurationDeductAmount: number_format((float) ($snapshotRow->free_duration_deduct_amount ?? 0), 2, '.', ''),
                couponDeductAmount: number_format((float) ($snapshotRow->coupon_deduct_amount ?? 0), 2, '.', ''),
                giftBalancePaidAmount: number_format((float) ($snapshotRow->gift_balance_paid_amount ?? 0), 2, '.', ''),
                principalBalancePaidAmount: number_format((float) ($snapshotRow->principal_balance_paid_amount ?? 0), 2, '.', ''),
                principalBalanceRefundedAmount: number_format((float) ($snapshotRow->principal_balance_refunded_amount ?? 0), 2, '.', ''),
                giftBalanceRefundedAmount: number_format((float) ($snapshotRow->gift_balance_refunded_amount ?? 0), 2, '.', ''),
                settlementBaseAmount: number_format((float) ($snapshotRow->settlement_base_amount ?? $snapshotRow->final_amount ?? $row->final_amount ?? 0), 2, '.', ''),
                walletPrincipalAmount: number_format((float) ($snapshotRow->wallet_principal_amount ?? 0), 2, '.', ''),
                walletGiftAmount: number_format((float) ($snapshotRow->wallet_gift_amount ?? 0), 2, '.', ''),
                channelPaidAmount: number_format((float) ($snapshotRow->channel_paid_amount ?? 0), 2, '.', ''),
                payableAmount: number_format((float) ($snapshotRow->payable_amount ?? $snapshotRow->final_amount ?? $row->final_amount ?? 0), 2, '.', ''),
                paidAmount: number_format((float) ($snapshotRow->paid_amount ?? 0), 2, '.', ''),
                refundAmount: number_format((float) ($snapshotRow->refund_amount ?? 0), 2, '.', ''),
                finalAmount: number_format((float) ($snapshotRow->final_amount ?? $row->final_amount ?? 0), 2, '.', ''),
                summaryAmount: number_format((float) ($snapshotRow->summary_amount ?? $snapshotRow->final_amount ?? $row->final_amount ?? 0), 2, '.', ''),
                currency: $snapshotRow->currency !== null ? (string) $snapshotRow->currency : 'CNY',
                breakdown: $this->decodeSnapshotBreakdown($snapshotRow->meta ?? null),
            )
            : new OrderAmountSnapshot(
                originalAmount: number_format((float) ($row->original_amount ?? 0), 2, '.', ''),
                finalAmount: number_format((float) ($row->final_amount ?? 0), 2, '.', ''),
            );

        return new OrderAggregate(
            id: (int) $row->id,
            orderNo: (string) $row->order_no,
            orderType: (string) $row->order_type,
            status: (string) $row->status,
            memberId: $row->member_id !== null ? (int) $row->member_id : null,
            merchantId: $row->merchant_id !== null ? (int) $row->merchant_id : null,
            storeId: $row->store_id !== null ? (int) $row->store_id : null,
            roomId: $row->room_id !== null ? (int) $row->room_id : null,
            amountSnapshot: $amountSnapshot,
            createdAt: $row->ordered_at !== null ? new DateTimeImmutable((string) $row->ordered_at) : null,
            paidAt: $row->paid_at !== null ? new DateTimeImmutable((string) $row->paid_at) : null,
            completedAt: $row->completed_at !== null ? new DateTimeImmutable((string) $row->completed_at) : null,
            legacySourceTable: $row->legacy_source_table !== null ? (string) $row->legacy_source_table : null,
            legacySourceId: $row->legacy_source_id !== null ? (int) $row->legacy_source_id : null,
            meta: is_string($row->meta) ? json_decode($row->meta, true, 512, JSON_THROW_ON_ERROR) : null,
            bookingLockNo: $row->booking_lock_no !== null ? (string) $row->booking_lock_no : null,
            reservationNo: $row->reservation_no !== null ? (string) $row->reservation_no : null,
            sourceNo: $row->source_no !== null ? (string) $row->source_no : null,
            sourceChannel: $row->source_channel !== null ? (string) $row->source_channel : null,
            idempotencyKey: $row->idempotency_key !== null ? (string) $row->idempotency_key : null,
        );
    }

    private function decodeSnapshotBreakdown(mixed $meta): ?array
    {
        if (! is_string($meta) || $meta === '') {
            return null;
        }

        try {
            $decoded = json_decode($meta, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        if (! is_array($decoded)) {
            return null;
        }

        $breakdown = $decoded['breakdown'] ?? null;

        return is_array($breakdown) ? $breakdown : $decoded;
    }
}
