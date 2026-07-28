<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Infrastructure\Repositories;

use App\Modules\ThirdParty\Coupon\Domain\Contracts\ThirdPartyCouponLogRepositoryInterface;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponLogDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponResultDto;
use App\Modules\ThirdParty\Coupon\Domain\Enums\ThirdPartyCouponActionType;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class EloquentThirdPartyCouponLogRepository implements ThirdPartyCouponLogRepositoryInterface
{
    public function create(ThirdPartyCouponLogDto $log): ThirdPartyCouponLogDto
    {
        $id = (int) DB::table('third_party_coupon_logs')->insertGetId([
            'log_no' => $log->logNo,
            'channel_type' => $log->channelType,
            'action_type' => $log->actionType->value,
            'request_no' => $log->requestNo,
            'voucher_code' => $log->voucherCode,
            'verify_id' => $log->verifyId,
            'user_id' => $log->userId,
            'store_id' => $log->storeId,
            'successful' => $log->successful,
            'status' => $log->status,
            'message' => $log->message,
            'raw_request' => json_encode($log->rawRequest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'raw_response' => json_encode($log->rawResponse, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'occurred_at' => ($log->occurredAt ?? new DateTimeImmutable())->format('Y-m-d H:i:s'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return new ThirdPartyCouponLogDto(
            id: $id,
            logNo: $log->logNo,
            channelType: $log->channelType,
            actionType: $log->actionType,
            requestNo: $log->requestNo,
            voucherCode: $log->voucherCode,
            verifyId: $log->verifyId,
            userId: $log->userId,
            storeId: $log->storeId,
            successful: $log->successful,
            status: $log->status,
            message: $log->message,
            rawRequest: $log->rawRequest,
            rawResponse: $log->rawResponse,
            occurredAt: $log->occurredAt,
        );
    }

    public function findSuccessfulAction(
        string $channelType,
        string $voucherCode,
        ?string $verifyId,
        ThirdPartyCouponActionType $actionType,
    ): ?ThirdPartyCouponResultDto {
        $query = DB::table('third_party_coupon_logs')
            ->where('channel_type', $channelType)
            ->where('voucher_code', $voucherCode)
            ->where('action_type', $actionType->value)
            ->where('successful', true);

        if ($verifyId !== null && $verifyId !== '') {
            $query->where('verify_id', $verifyId);
        }

        $record = $query->latest('id')->first();

        if ($record === null) {
            return null;
        }

        return new ThirdPartyCouponResultDto(
            successful: (bool) $record->successful,
            status: (string) $record->status,
            channelType: (string) $record->channel_type,
            voucherCode: (string) $record->voucher_code,
            verifyId: $record->verify_id !== null ? (string) $record->verify_id : null,
            message: $record->message !== null ? (string) $record->message : null,
            rawPayload: $record->raw_response !== null ? (array) json_decode((string) $record->raw_response, true) : [],
            occurredAt: $record->occurred_at !== null ? new DateTimeImmutable((string) $record->occurred_at) : null,
        );
    }
}
