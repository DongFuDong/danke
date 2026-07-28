<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Infrastructure\Repositories;

use App\Modules\Benefit\Domain\Contracts\BenefitOrderRepositoryInterface;
use App\Modules\Benefit\Domain\DTO\BenefitOrderDto;
use App\Modules\Benefit\Domain\Enums\BenefitOrderStatus;
use App\Modules\Benefit\Domain\Enums\BenefitType;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentBenefitOrderRepository implements BenefitOrderRepositoryInterface
{
    public function findByBenefitOrderNo(string $benefitOrderNo): ?BenefitOrderDto
    {
        $record = DB::table('benefit_orders')
            ->where('benefit_order_no', $benefitOrderNo)
            ->first();

        if ($record === null) {
            return null;
        }

        return $this->mapRecord($record);
    }

    public function create(BenefitOrderDto $order): BenefitOrderDto
    {
        $id = (int) DB::table('benefit_orders')->insertGetId([
            'benefit_order_no' => $order->benefitOrderNo,
            'user_id' => $order->userId,
            'template_id' => $order->templateId,
            'benefit_type' => $order->benefitType->value,
            'status' => $order->status->value,
            'source_type' => $order->sourceType,
            'source_id' => $order->sourceId,
            'source_no' => $order->sourceNo,
            'source_channel' => $order->sourceChannel,
            'grant_status' => $order->grantStatus,
            'payment_order_no' => $order->paymentOrderNo,
            'payment_transaction_no' => $order->paymentTransactionNo,
            'out_trade_no' => $order->outTradeNo,
            'third_channel_type' => $order->thirdChannelType,
            'third_voucher_code' => $order->thirdVoucherCode,
            'third_verify_id' => $order->thirdVerifyId,
            'granted_benefit_id' => $order->grantedBenefitId,
            'franchisee_id' => $order->franchiseeId,
            'store_id' => $order->storeId,
            'operator_type' => $order->operatorType,
            'operator_id' => $order->operatorId,
            'idempotency_key' => $order->idempotencyKey,
            'paid_at' => $order->paidAt?->format('Y-m-d H:i:s'),
            'metadata' => json_encode($order->metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new BenefitOrderDto(
            id: $id,
            benefitOrderNo: $order->benefitOrderNo,
            userId: $order->userId,
            benefitType: $order->benefitType,
            status: $order->status,
            templateId: $order->templateId,
            sourceType: $order->sourceType,
            sourceId: $order->sourceId,
            sourceNo: $order->sourceNo,
            sourceChannel: $order->sourceChannel,
            grantStatus: $order->grantStatus,
            paymentOrderNo: $order->paymentOrderNo,
            paymentTransactionNo: $order->paymentTransactionNo,
            outTradeNo: $order->outTradeNo,
            thirdChannelType: $order->thirdChannelType,
            thirdVoucherCode: $order->thirdVoucherCode,
            thirdVerifyId: $order->thirdVerifyId,
            grantedBenefitId: $order->grantedBenefitId,
            franchiseeId: $order->franchiseeId,
            storeId: $order->storeId,
            operatorType: $order->operatorType,
            operatorId: $order->operatorId,
            idempotencyKey: $order->idempotencyKey,
            paidAt: $order->paidAt,
            metadata: $order->metadata,
        );
    }

    private function mapRecord(object $record): BenefitOrderDto
    {
        return new BenefitOrderDto(
            id: (int) $record->id,
            benefitOrderNo: (string) $record->benefit_order_no,
            userId: (int) $record->user_id,
            benefitType: BenefitType::from((string) $record->benefit_type),
            status: BenefitOrderStatus::from((string) $record->status),
            templateId: $record->template_id !== null ? (int) $record->template_id : null,
            sourceType: $record->source_type !== null ? (string) $record->source_type : null,
            sourceId: $record->source_id !== null ? (string) $record->source_id : null,
            sourceNo: $record->source_no !== null ? (string) $record->source_no : null,
            sourceChannel: $record->source_channel !== null ? (string) $record->source_channel : null,
            grantStatus: (string) $record->grant_status,
            paymentOrderNo: $record->payment_order_no !== null ? (string) $record->payment_order_no : null,
            paymentTransactionNo: $record->payment_transaction_no !== null ? (string) $record->payment_transaction_no : null,
            outTradeNo: $record->out_trade_no !== null ? (string) $record->out_trade_no : null,
            thirdChannelType: $record->third_channel_type !== null ? (string) $record->third_channel_type : null,
            thirdVoucherCode: $record->third_voucher_code !== null ? (string) $record->third_voucher_code : null,
            thirdVerifyId: $record->third_verify_id !== null ? (string) $record->third_verify_id : null,
            grantedBenefitId: $record->granted_benefit_id !== null ? (int) $record->granted_benefit_id : null,
            franchiseeId: (int) $record->franchisee_id,
            storeId: $record->store_id !== null ? (int) $record->store_id : null,
            operatorType: $record->operator_type !== null ? (string) $record->operator_type : null,
            operatorId: $record->operator_id !== null ? (int) $record->operator_id : null,
            idempotencyKey: $record->idempotency_key !== null ? (string) $record->idempotency_key : null,
            paidAt: $record->paid_at !== null ? new DateTimeImmutable((string) $record->paid_at) : null,
            metadata: $record->metadata !== null ? (array) json_decode((string) $record->metadata, true) : [],
        );
    }
}
