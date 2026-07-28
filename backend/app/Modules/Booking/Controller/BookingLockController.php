<?php

declare(strict_types=1);

namespace App\Modules\Booking\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Application\Services\BookingLockService;
use App\Modules\Booking\Application\Services\TimeSlotService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BookingLockController extends Controller
{
    public function __construct(
        private readonly TimeSlotService $timeSlotService,
    ) {
    }

    public function availableSlots(int $roomId, Request $request): JsonResponse
    {
        $validated = Validator::make(
            array_merge($request->query(), ['room_id' => $roomId]),
            [
                'room_id' => ['required', 'integer', 'min:1'],
                'store_id' => ['nullable', 'integer', 'min:1'],
                'date' => ['nullable', 'date'],
                'start_at' => ['nullable', 'date'],
                'end_at' => ['nullable', 'date'],
                'now' => ['nullable', 'date'],
                'hold_base_at' => ['nullable', 'date'],
                'slot_count' => ['nullable', 'integer', 'min:1', 'max:96'],
                'interval_minutes' => ['nullable', 'integer', 'min:1', 'max:720'],
                'slot_duration_minutes' => ['nullable', 'integer', 'min:1', 'max:720'],
                'business_hours' => ['nullable', 'array'],
                'business_hours.*.start' => ['nullable', 'string'],
                'business_hours.*.end' => ['nullable', 'string'],
                'cleaning_buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:720'],
                'occupied_ranges' => ['nullable', 'array'],
            ]
        )->validate();

        return ApiResponse::success(
            $this->timeSlotService->queryAvailableSlots($validated),
            'available slots loaded'
        );
    }

    public function lock(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'store_id' => ['nullable', 'integer', 'min:1'],
            'room_id' => ['required', 'integer', 'min:1'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date'],
            'reservation_no' => ['nullable', 'string', 'max:64'],
            'source_no' => ['nullable', 'string', 'max:64'],
            'hold_seconds' => ['nullable', 'integer', 'min:60', 'max:3600'],
            'hold_base_at' => ['nullable', 'date'],
            'now' => ['nullable', 'date'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
            'cleaning_buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:720'],
            'source' => ['nullable', 'string', 'max:32'],
            'meta' => ['nullable', 'array'],
            'business_hours' => ['nullable', 'array'],
            'business_hours.*.start' => ['nullable', 'string'],
            'business_hours.*.end' => ['nullable', 'string'],
            'occupied_ranges' => ['nullable', 'array'],
        ])->validate();

        $result = $this->timeSlotService->holdSlots($validated);
        if (! ($result['accepted'] ?? false)) {
            return ApiResponse::error(
                code: 140901,
                message: 'booking lock rejected',
                status: 409,
                data: [
                    'status' => $result['status'] ?? null,
                    'conflict_reason' => $result['conflict_reason'] ?? null,
                    'blocking_lock_no' => $result['blocking_lock_no'] ?? $result['lock_result']['blocking_lock_no'] ?? null,
                    'availability' => $result['availability'] ?? null,
                    'usage' => [
                        'retry' => 'Retry with another time range or wait until the active hold expires.',
                    ],
                ],
            );
        }

        return ApiResponse::success([
            'lock_no' => $result['lock_no'] ?? $result['lock_result']['lock_no'] ?? null,
            'lock_token' => $result['lock_result']['lock_token'] ?? null,
            'expire_at' => $result['lock_result']['expire_at'] ?? $result['hold_expires_at'] ?? null,
            'locked_slot' => $result['lock_result']['locked_slot'] ?? null,
            'accepted' => (bool) ($result['accepted'] ?? false),
            'status' => $result['status'] ?? null,
            'conflict_reason' => $result['conflict_reason'] ?? null,
            'blocking_lock_no' => $result['lock_result']['blocking_lock_no'] ?? null,
            'usage' => [
                'release_requires' => 'lock_no + lock_token for user-initiated release',
                'cancel_release_allows' => 'reservation_no plus release_reason=order_cancel for system cancellation flow',
            ],
        ], 'booking lock created', 201);
    }

    public function release(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'lock_no' => ['nullable', 'string', 'max:64'],
            'reservation_no' => ['nullable', 'string', 'max:64'],
            'lock_token' => ['nullable', 'string', 'max:64'],
            'active_token' => ['nullable', 'string', 'max:64'],
            'release_reason' => ['nullable', 'string', 'max:32'],
            'force_release' => ['nullable', 'boolean'],
            'released_at' => ['nullable', 'date'],
        ])->after(function ($validator) use ($request): void {
            if (! $request->filled('lock_no') && ! $request->filled('reservation_no')) {
                $validator->errors()->add('lock_no', 'Either lock_no or reservation_no is required.');
            }

            $reason = (string) $request->input('release_reason', '');
            if ($reason === '' || $reason === 'user_active_release') {
                if (! $request->filled('lock_token') && ! $request->filled('active_token')) {
                    $validator->errors()->add('lock_token', 'User-initiated release requires lock_token.');
                }
            }
        })->validate();

        $payload = $validated;
        $payload['release_reason'] ??= 'user_active_release';

        $result = $this->timeSlotService->releaseSlots($payload);
        if (! ($result['released'] ?? false)) {
            $status = ($result['status'] ?? null) === 'not_found' ? 404 : 409;
            $code = ($result['status'] ?? null) === 'not_found' ? 140404 : 140902;
            $message = ($result['status'] ?? null) === 'not_found'
                ? 'booking lock not found'
                : 'booking lock release rejected';

            return ApiResponse::error(
                code: $code,
                message: $message,
                status: $status,
                data: [
                    'status' => $result['status'] ?? null,
                    'released' => false,
                    'lock_no' => $result['lock_no'] ?? $result['lock_result']['lock_no'] ?? null,
                    'conflict_reason' => $result['lock_result']['conflict_reason'] ?? null,
                    'release_reason' => $payload['release_reason'],
                    'usage' => [
                        'user_release' => 'Provide the original lock_token when releasing an active user hold.',
                        'order_cancel_release' => 'System cancellation may release by reservation_no with release_reason=order_cancel.',
                    ],
                ],
            );
        }

        return ApiResponse::success([
            'released' => (bool) ($result['released'] ?? false),
            'lock_no' => $result['lock_no'] ?? $result['lock_result']['lock_no'] ?? null,
            'lock_token' => $result['lock_result']['lock_token'] ?? null,
            'status' => $result['status'] ?? null,
            'release_reason' => $payload['release_reason'],
            'usage' => [
                'user_release' => 'Provide lock_no + lock_token to avoid releasing another active hold.',
                'order_cancel_release' => 'Provide reservation_no and release_reason=order_cancel when the order flow owns the reservation.',
            ],
        ], 'booking lock released');
    }
}
