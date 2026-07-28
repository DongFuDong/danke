<?php

declare(strict_types=1);

namespace App\Modules\UserApi\Controller;

use App\Http\Controllers\Controller;
use App\Modules\ThirdParty\Coupon\Application\Services\ThirdPartyCouponService;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponQueryRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponResultDto;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class UserThirdPartyCouponController extends Controller
{
    public function __construct(
        private readonly ThirdPartyCouponService $thirdPartyCouponService,
    ) {
    }

    public function precheck(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'voucher_code' => ['required', 'string', 'max:128'],
            'channel_type' => ['required', 'string', 'max:64'],
            'store_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        $requestNo = 'TPC-PRE-' . now()->format('YmdHis') . strtoupper(Str::random(6));
        $storeId = isset($validated['store_id']) ? (int) $validated['store_id'] : null;

        $queryResult = $this->thirdPartyCouponService->query(new ThirdPartyCouponQueryRequestDto(
            requestNo: $requestNo,
            channelType: (string) $validated['channel_type'],
            voucherCode: (string) $validated['voucher_code'],
            verifyId: null,
            userId: $this->resolveMemberId($request),
            storeId: $storeId,
        ));

        $precheck = $this->buildPrecheckPayload(
            result: $queryResult,
            storeId: $storeId,
        );

        return ApiResponse::success($precheck, 'third-party coupon precheck success');
    }

    public function consumeForReservation(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'voucher_code' => ['required', 'string', 'max:128'],
            'channel_type' => ['required', 'string', 'max:64'],
            'verify_id' => ['nullable', 'string', 'max:128'],
            'store_id' => ['required', 'integer', 'min:1'],
            'room_id' => ['required', 'integer', 'min:1'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'reservation_context' => ['nullable', 'array'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
        ])->validate();

        $context = is_array($validated['reservation_context'] ?? null)
            ? $validated['reservation_context']
            : [];

        $compatibility = $this->validateReservationCompatibility(
            precheckSnapshot: $context,
            storeId: (int) $validated['store_id'],
            roomId: (int) $validated['room_id'],
            startAt: (string) $validated['start_at'],
            endAt: (string) $validated['end_at'],
        );

        if (! $compatibility['compatible']) {
            return ApiResponse::error(
                code: 140923,
                message: (string) $compatibility['message'],
                status: 422,
                data: [
                    'failure_reason_code' => $compatibility['code'],
                    'failure_reason_message' => $compatibility['message'],
                    'applicable_rules' => $compatibility['rules'],
                ],
            );
        }

        $consumeRequest = new ThirdPartyCouponRequestDto(
            requestNo: (string) ($validated['idempotency_key'] ?? ('TPC-CONSUME-' . now()->format('YmdHis') . strtoupper(Str::random(6)))),
            channelType: (string) $validated['channel_type'],
            voucherCode: (string) $validated['voucher_code'],
            verifyId: isset($validated['verify_id']) ? (string) $validated['verify_id'] : null,
            userId: $this->resolveMemberId($request),
            storeId: (int) $validated['store_id'],
            amount: isset($context['amount']) ? (string) $context['amount'] : null,
        );

        $result = $this->thirdPartyCouponService->consume($consumeRequest);

        return ApiResponse::success([
            'consume_status' => $result->successful ? 'SUCCESS' : 'FAILED',
            'consume_message' => $result->message,
            'channel_type' => $result->channelType,
            'voucher_code' => $result->voucherCode,
            'verify_id' => $result->verifyId,
            'third_party_coupon_binding' => $this->buildCouponBindingSnapshot(
                result: $result,
                storeId: (int) $validated['store_id'],
                roomId: (int) $validated['room_id'],
                startAt: (string) $validated['start_at'],
                endAt: (string) $validated['end_at'],
                precheckSnapshot: $context,
            ),
            'writeoff_snapshot' => $result->rawPayload,
        ], 'third-party coupon consume success');
    }

    /**
     * @return array<string, mixed>
     */
    public function buildReservationCouponContext(
        Request $request,
        array $payload,
        int $storeId,
        int $roomId,
        string $startAt,
        string $endAt,
        string $reservationNo,
    ): array {
        $voucherCode = trim((string) ($payload['voucher_code'] ?? ''));
        $channelType = trim((string) ($payload['channel_type'] ?? ''));

        if ($voucherCode === '' || $channelType === '') {
            return [];
        }

        $precheckSnapshot = is_array($payload['reservation_context'] ?? null)
            ? $payload['reservation_context']
            : (is_array($payload['precheck_snapshot'] ?? null) ? $payload['precheck_snapshot'] : []);

        $compatibility = $this->validateReservationCompatibility(
            precheckSnapshot: $precheckSnapshot,
            storeId: $storeId,
            roomId: $roomId,
            startAt: $startAt,
            endAt: $endAt,
        );

        if (! $compatibility['compatible']) {
            throw new \DomainException((string) $compatibility['message']);
        }

        $consumeRequest = new ThirdPartyCouponRequestDto(
            requestNo: (string) ($payload['idempotency_key'] ?? sprintf('reservation:%s:%s', $reservationNo, $voucherCode)),
            channelType: $channelType,
            voucherCode: $voucherCode,
            verifyId: isset($payload['verify_id']) ? (string) $payload['verify_id'] : null,
            userId: $this->resolveMemberId($request),
            storeId: $storeId,
            amount: isset($precheckSnapshot['amount']) ? (string) $precheckSnapshot['amount'] : null,
        );

        $result = $this->thirdPartyCouponService->consume($consumeRequest);

        if (! $result->successful) {
            throw new \DomainException((string) ($result->message ?: '第三方团购券核销失败'));
        }

        return $this->buildCouponBindingSnapshot(
            result: $result,
            storeId: $storeId,
            roomId: $roomId,
            startAt: $startAt,
            endAt: $endAt,
            precheckSnapshot: $precheckSnapshot,
        );
    }

    /**
     * @param array<string, mixed> $precheckSnapshot
     * @return array<string, mixed>
     */
    private function validateReservationCompatibility(
        array $precheckSnapshot,
        int $storeId,
        int $roomId,
        string $startAt,
        string $endAt,
    ): array {
        $rules = [
            'support_reservation' => (bool) ($precheckSnapshot['support_reservation'] ?? true),
            'applicable_store_ids' => $this->normalizeIdList($precheckSnapshot['applicable_store_ids'] ?? []),
            'applicable_room_type_ids' => $this->normalizeIdList($precheckSnapshot['applicable_room_type_ids'] ?? []),
            'applicable_business_types' => $this->normalizeStringList($precheckSnapshot['applicable_business_types'] ?? []),
            'applicable_time_ranges' => is_array($precheckSnapshot['applicable_time_ranges'] ?? null)
                ? $precheckSnapshot['applicable_time_ranges']
                : [],
        ];

        if (! $rules['support_reservation']) {
            return [
                'compatible' => false,
                'code' => 'UNSUPPORTED_RESERVATION',
                'message' => '当前团购券不支持预约使用',
                'rules' => $rules,
            ];
        }

        if ($rules['applicable_store_ids'] !== [] && ! in_array((string) $storeId, $rules['applicable_store_ids'], true)) {
            return [
                'compatible' => false,
                'code' => 'STORE_NOT_MATCHED',
                'message' => '当前门店不在团购券适用范围内',
                'rules' => $rules,
            ];
        }

        $room = DB::table('rooms')
            ->select(['id', 'room_category_id', 'business_type'])
            ->where('id', $roomId)
            ->first();

        $roomTypeId = $room !== null ? (string) ($room->room_category_id ?? '') : '';
        $businessType = $room !== null ? strtoupper(trim((string) ($room->business_type ?? ''))) : '';

        if ($rules['applicable_room_type_ids'] !== [] && $roomTypeId !== '' && ! in_array($roomTypeId, $rules['applicable_room_type_ids'], true)) {
            return [
                'compatible' => false,
                'code' => 'ROOM_TYPE_NOT_MATCHED',
                'message' => '当前房型不支持使用这张团购券',
                'rules' => $rules,
            ];
        }

        if ($rules['applicable_business_types'] !== [] && $businessType !== '' && ! in_array($businessType, $rules['applicable_business_types'], true)) {
            return [
                'compatible' => false,
                'code' => 'BUSINESS_TYPE_NOT_MATCHED',
                'message' => '当前业务类型不支持使用这张团购券',
                'rules' => $rules,
            ];
        }

        if (! $this->matchTimeRanges($startAt, $endAt, $rules['applicable_time_ranges'])) {
            return [
                'compatible' => false,
                'code' => 'TIME_RANGE_NOT_MATCHED',
                'message' => '当前预约时段不在团购券适用范围内',
                'rules' => $rules,
            ];
        }

        return [
            'compatible' => true,
            'code' => 'OK',
            'message' => '当前团购券可用于本次预约',
            'rules' => $rules,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPrecheckPayload(ThirdPartyCouponResultDto $result, ?int $storeId): array
    {
        $storeIds = $storeId !== null ? [(string) $storeId] : [];
        $rawPayload = $result->rawPayload;

        return [
            'voucher_code' => $result->voucherCode,
            'channel_type' => $result->channelType,
            'title' => $result->title ?: '第三方团购券',
            'verify_id' => $result->verifyId,
            'amount' => $result->amount ?: '0.00',
            'applicable_store_ids' => $this->normalizeIdList($rawPayload['applicable_store_ids'] ?? $storeIds),
            'applicable_room_type_ids' => $this->normalizeIdList($rawPayload['applicable_room_type_ids'] ?? []),
            'applicable_business_types' => $this->normalizeStringList($rawPayload['applicable_business_types'] ?? []),
            'applicable_date_ranges' => is_array($rawPayload['applicable_date_ranges'] ?? null) ? $rawPayload['applicable_date_ranges'] : [],
            'applicable_time_ranges' => is_array($rawPayload['applicable_time_ranges'] ?? null) ? $rawPayload['applicable_time_ranges'] : [[
                'start' => '00:00',
                'end' => '23:59',
            ]],
            'support_reservation' => (bool) ($rawPayload['support_reservation'] ?? true),
            'precheck_status' => $result->successful ? 'SUCCESS' : 'FAILED',
            'precheck_message' => $result->message ?: ($result->successful ? '团购券预检通过' : '团购券预检失败'),
            'precheck_snapshot' => [
                'voucher_code' => $result->voucherCode,
                'channel_type' => $result->channelType,
                'verify_id' => $result->verifyId,
                'title' => $result->title ?: '第三方团购券',
                'amount' => $result->amount ?: '0.00',
                'support_reservation' => (bool) ($rawPayload['support_reservation'] ?? true),
                'applicable_store_ids' => $this->normalizeIdList($rawPayload['applicable_store_ids'] ?? $storeIds),
                'applicable_room_type_ids' => $this->normalizeIdList($rawPayload['applicable_room_type_ids'] ?? []),
                'applicable_business_types' => $this->normalizeStringList($rawPayload['applicable_business_types'] ?? []),
                'applicable_date_ranges' => is_array($rawPayload['applicable_date_ranges'] ?? null) ? $rawPayload['applicable_date_ranges'] : [],
                'applicable_time_ranges' => is_array($rawPayload['applicable_time_ranges'] ?? null) ? $rawPayload['applicable_time_ranges'] : [[
                    'start' => '00:00',
                    'end' => '23:59',
                ]],
                'raw_payload' => $rawPayload,
            ],
            'applicable_rules' => [
                'store_required' => true,
                'single_coupon_only' => true,
                'coupon_priority' => 'third_party_coupon',
            ],
            'failure_reason_code' => $result->successful ? null : 'PRECHECK_FAILED',
            'failure_reason_message' => $result->successful ? null : ($result->message ?: '团购券预检失败'),
        ];
    }

    /**
     * @param array<string, mixed> $precheckSnapshot
     * @return array<string, mixed>
     */
    private function buildCouponBindingSnapshot(
        ThirdPartyCouponResultDto $result,
        int $storeId,
        int $roomId,
        string $startAt,
        string $endAt,
        array $precheckSnapshot,
    ): array {
        return [
            'channel_type' => $result->channelType,
            'voucher_code' => $result->voucherCode,
            'verify_id' => $result->verifyId,
            'consume_status' => $result->successful ? 'SUCCESS' : 'FAILED',
            'consume_amount' => $result->amount ?: ($precheckSnapshot['amount'] ?? '0.00'),
            'title' => $result->title ?: ($precheckSnapshot['title'] ?? '第三方团购券'),
            'message' => $result->message,
            'store_id' => $storeId,
            'room_id' => $roomId,
            'start_at' => $startAt,
            'end_at' => $endAt,
            'support_reservation' => (bool) ($precheckSnapshot['support_reservation'] ?? true),
            'applicable_store_ids' => $this->normalizeIdList($precheckSnapshot['applicable_store_ids'] ?? []),
            'applicable_room_type_ids' => $this->normalizeIdList($precheckSnapshot['applicable_room_type_ids'] ?? []),
            'applicable_business_types' => $this->normalizeStringList($precheckSnapshot['applicable_business_types'] ?? []),
            'applicable_date_ranges' => is_array($precheckSnapshot['applicable_date_ranges'] ?? null) ? $precheckSnapshot['applicable_date_ranges'] : [],
            'applicable_time_ranges' => is_array($precheckSnapshot['applicable_time_ranges'] ?? null) ? $precheckSnapshot['applicable_time_ranges'] : [],
            'precheck_snapshot' => $precheckSnapshot,
            'raw_snapshot' => $result->rawPayload,
        ];
    }

    /**
     * @param mixed $value
     * @return list<string>
     */
    private function normalizeIdList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map(static function (mixed $item): string {
            if (is_int($item) || is_float($item)) {
                return (string) $item;
            }

            if (is_string($item)) {
                return trim($item);
            }

            return '';
        }, $value), static fn (string $item): bool => $item !== ''));
    }

    /**
     * @param mixed $value
     * @return list<string>
     */
    private function normalizeStringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map(static function (mixed $item): string {
            return is_string($item) ? strtoupper(trim($item)) : '';
        }, $value), static fn (string $item): bool => $item !== ''));
    }

    /**
     * @param array<int, array<string, mixed>> $timeRanges
     */
    private function matchTimeRanges(string $startAt, string $endAt, array $timeRanges): bool
    {
        if ($timeRanges === []) {
            return true;
        }

        $startTime = substr(date('H:i', strtotime($startAt)), 0, 5);
        $endTime = substr(date('H:i', strtotime($endAt)), 0, 5);

        foreach ($timeRanges as $range) {
            $rangeStart = isset($range['start']) ? substr((string) $range['start'], 0, 5) : '';
            $rangeEnd = isset($range['end']) ? substr((string) $range['end'], 0, 5) : '';

            if ($rangeStart === '' || $rangeEnd === '') {
                continue;
            }

            if ($startTime >= $rangeStart && $endTime <= $rangeEnd) {
                return true;
            }
        }

        return false;
    }

    private function resolveMemberId(Request $request): int
    {
        return (int) ($request->attributes->get('user_id') ?? $request->input('user_id', 1001));
    }
}
