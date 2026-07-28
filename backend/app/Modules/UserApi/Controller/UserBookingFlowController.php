<?php

declare(strict_types=1);

namespace App\Modules\UserApi\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Application\Services\BookingLockService;
use App\Modules\Order\Application\Services\OrderApplicationService;
use App\Modules\OrderCenter\Domain\Entities\OrderAggregate;
use App\Modules\Payment\Application\Services\OrderPaymentService;
use App\Modules\Payment\Domain\Contracts\PaymentTransactionRepository;
use App\Modules\Payment\Domain\Entities\PaymentTransaction;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class UserBookingFlowController extends Controller
{
    public function __construct(
        private readonly BookingLockService $bookingLockService,
        private readonly OrderApplicationService $orderApplicationService,
        private readonly OrderPaymentService $orderPaymentService,
        private readonly PaymentTransactionRepository $paymentTransactionRepository,
        private readonly UserThirdPartyCouponController $userThirdPartyCouponController,
    ) {
    }

    public function createReservation(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'store_id' => ['required', 'integer', 'min:1'],
            'room_id' => ['required', 'integer', 'min:1'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'package_plan_id' => ['nullable', 'integer', 'min:1'],
            'member_card_id' => ['nullable'],
            'card_id' => ['nullable'],
            'coupon_code' => ['nullable', 'string', 'max:64'],
            'certificate_id' => ['nullable', 'string', 'max:64'],
            'third_party_coupon' => ['nullable', 'array'],
            'third_party_coupon.voucher_code' => ['nullable', 'string', 'max:128'],
            'third_party_coupon.channel_type' => ['nullable', 'string', 'max:64'],
            'third_party_coupon.verify_id' => ['nullable', 'string', 'max:128'],
            'third_party_coupon.idempotency_key' => ['nullable', 'string', 'max:128'],
            'third_party_coupon.reservation_context' => ['nullable', 'array'],
        ])->validate();

        $reservationNo = 'RSV-' . now()->format('YmdHis') . strtoupper(Str::random(6));
        $lockPayload = [
            'store_id' => (int) $validated['store_id'],
            'room_id' => (int) $validated['room_id'],
            'start_at' => (string) $validated['start_at'],
            'end_at' => (string) $validated['end_at'],
            'reservation_no' => $reservationNo,
            'source_no' => $reservationNo,
            'source' => 'user_booking',
            'idempotency_key' => 'reservation:' . $reservationNo,
            'meta' => [
                'channel' => 'user_app',
            ],
        ];

        $lockResult = $this->bookingLockService->lock($lockPayload);
        if (! ($lockResult['accepted'] ?? false)) {
            return ApiResponse::error(
                code: 140901,
                message: 'booking slot unavailable',
                status: 409,
                data: [
                    'reservation_no' => $reservationNo,
                    'lock_result' => $lockResult,
                ],
            );
        }

        try {
        $priceSnapshot = $this->buildPriceSnapshot(
            storeId: (int) $validated['store_id'],
            roomId: (int) $validated['room_id'],
            startAt: (string) $validated['start_at'],
            endAt: (string) $validated['end_at'],
        );

        $thirdPartyCoupon = [];
        if (is_array($validated['third_party_coupon'] ?? null)) {
            $thirdPartyCoupon = $this->userThirdPartyCouponController->buildReservationCouponContext(
                request: $request,
                payload: $validated['third_party_coupon'],
                storeId: (int) $validated['store_id'],
                roomId: (int) $validated['room_id'],
                startAt: (string) $validated['start_at'],
                endAt: (string) $validated['end_at'],
                reservationNo: $reservationNo,
            );
        }

        $reservationMeta = [
            'lock_no' => $lockResult['lock_no'] ?? null,
            'lock_token' => $lockResult['lock_token'] ?? null,
            'package_plan_id' => $validated['package_plan_id'] ?? null,
            'member_card_id' => $validated['member_card_id'] ?? null,
            'card_id' => $validated['card_id'] ?? null,
            'coupon_code' => $validated['coupon_code'] ?? null,
            'certificate_id' => $validated['certificate_id'] ?? null,
            'third_party_coupon' => $thirdPartyCoupon !== [] ? $thirdPartyCoupon : null,
        ];

        $reservationId = DB::table('reservations')->insertGetId([
            'reservation_no' => $reservationNo,
            'member_id' => $this->resolveMemberId($request),
            'store_id' => (int) $validated['store_id'],
            'room_id' => (int) $validated['room_id'],
            'origin_room_id' => (int) $validated['room_id'],
            'status' => 'pending_payment',
            'order_type' => 'booking_room',
            'pay_type' => 'wechat',
            'start_at' => $validated['start_at'],
            'end_at' => $validated['end_at'],
            'price_snapshot' => json_encode($priceSnapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'active_price_rule_snapshot' => json_encode([
                'rule_id' => $priceSnapshot['rule_id'],
                'current_price' => $priceSnapshot['current_price'],
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'payment_snapshot' => json_encode([
                'channel' => 'wechat',
                'status' => 'pending',
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'meta' => json_encode($reservationMeta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('reservation_slots')->insert([
            'reservation_id' => $reservationId,
            'reservation_no' => $reservationNo,
            'room_id' => (int) $validated['room_id'],
            'package_plan_id' => isset($validated['package_plan_id']) ? (int) $validated['package_plan_id'] : null,
            'status' => 'pending_payment',
            'start_at' => $validated['start_at'],
            'end_at' => $validated['end_at'],
            'duration_seconds' => max(
                0,
                strtotime((string) $validated['end_at']) - strtotime((string) $validated['start_at'])
            ),
            'amount_snapshot' => json_encode($priceSnapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'meta' => json_encode([
                'lock_no' => $lockResult['lock_no'] ?? null,
                'lock_token' => $lockResult['lock_token'] ?? null,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ApiResponse::success([
            'reservation_no' => $reservationNo,
            'reservation' => [
                'id' => $reservationId,
                'reservation_id' => $reservationId,
                'reservation_no' => $reservationNo,
                'reservationNo' => $reservationNo,
                'store_id' => (int) $validated['store_id'],
                'room_id' => (int) $validated['room_id'],
                'status' => 'PENDING_PAYMENT',
                'start_at' => date('Y-m-d H:i:s', strtotime((string) $validated['start_at'])),
                'end_at' => date('Y-m-d H:i:s', strtotime((string) $validated['end_at'])),
                'price_snapshot' => $priceSnapshot,
                'third_party_coupon' => $thirdPartyCoupon !== [] ? $thirdPartyCoupon : null,
            ],
            'detail' => [
                'reservation_no' => $reservationNo,
                'reservation' => [
                    'id' => $reservationId,
                    'reservation_id' => $reservationId,
                    'reservation_no' => $reservationNo,
                    'reservationNo' => $reservationNo,
                    'store_id' => (int) $validated['store_id'],
                    'room_id' => (int) $validated['room_id'],
                    'status' => 'PENDING_PAYMENT',
                    'start_at' => date('Y-m-d H:i:s', strtotime((string) $validated['start_at'])),
                    'end_at' => date('Y-m-d H:i:s', strtotime((string) $validated['end_at'])),
                    'price_snapshot' => $priceSnapshot,
                    'third_party_coupon' => $thirdPartyCoupon !== [] ? $thirdPartyCoupon : null,
                ],
            ],
            'booking_lock' => [
                'lock_no' => $lockResult['lock_no'] ?? null,
                'lock_token' => $lockResult['lock_token'] ?? null,
                'expire_at' => $lockResult['expire_at'] ?? null,
            ],
        ], 'reservation created', 201);
        } catch (\Throwable $exception) {
            $this->bookingLockService->release([
                'lock_no' => $lockResult['lock_no'] ?? null,
                'lock_token' => $lockResult['lock_token'] ?? null,
                'force_release' => true,
                'release_reason' => 'reservation_create_failed',
                'released_at' => now()->toDateTimeString(),
            ]);

            throw $exception;
        }
    }

    public function createPayment(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'resource_type' => ['nullable', 'string', 'max:32'],
            'resource_no' => ['required', 'string', 'max:64'],
            'channel' => ['nullable', 'string', 'max:32'],
            'payer_id' => ['nullable'],
            'wallet_amount' => ['nullable'],
            'member_card_id' => ['nullable'],
            'card_id' => ['nullable'],
        ])->validate();

        $reservationNo = (string) $validated['resource_no'];
        $reservation = DB::table('reservations')
            ->where('reservation_no', $reservationNo)
            ->first();

        if ($reservation === null) {
            return ApiResponse::error(
                code: 140404,
                message: 'reservation not found',
                status: 404,
            );
        }

        $priceSnapshot = $this->decodeJsonObject($reservation->price_snapshot);
        $meta = $this->decodeJsonObject($reservation->meta);
        $lockNo = (string) ($meta['lock_no'] ?? '');
        $lockToken = (string) ($meta['lock_token'] ?? '');
        $thirdPartyCoupon = is_array($meta['third_party_coupon'] ?? null) ? $meta['third_party_coupon'] : [];
        $payableAmount = (string) ($priceSnapshot['payable_amount'] ?? $priceSnapshot['final_amount'] ?? '0.01');
        $orderNo = 'ORD-' . now()->format('YmdHis') . strtoupper(Str::random(6));
        $memberId = $this->resolveMemberId($request);
        $channel = (string) ($validated['channel'] ?? 'wechat');

        try {
            $createOrderResult = $this->orderApplicationService->createOrder([
                'room_id' => (int) $reservation->room_id,
                'store_id' => (int) $reservation->store_id,
                'member_id' => $memberId,
                'reservation_no' => $reservationNo,
                'source_no' => $reservationNo,
                'source_channel' => 'user_app',
                'order_no' => $orderNo,
                'lock_no' => $lockNo,
                'lock_token' => $lockToken,
                'start_at' => (string) $reservation->start_at,
                'end_at' => (string) $reservation->end_at,
                'price_snapshot' => [
                    'room_name' => $priceSnapshot['room_name'] ?? ('Room #' . $reservation->room_id),
                    'store_name' => $priceSnapshot['store_name'] ?? ('Store #' . $reservation->store_id),
                    'original_amount' => $priceSnapshot['original_amount'] ?? $payableAmount,
                    'final_amount' => $priceSnapshot['final_amount'] ?? $payableAmount,
                    'payable_amount' => $payableAmount,
                    'unit_price' => $priceSnapshot['current_price'] ?? $priceSnapshot['unit_price'] ?? $payableAmount,
                ],
                'meta' => [
                    'reservation_no' => $reservationNo,
                    'store_name' => $priceSnapshot['store_name'] ?? ('Store #' . $reservation->store_id),
                    'room_name' => $priceSnapshot['room_name'] ?? ('Room #' . $reservation->room_id),
                    'third_party_coupon' => $thirdPartyCoupon !== [] ? $thirdPartyCoupon : null,
                ],
            ]);
        } catch (\Throwable $exception) {
            return ApiResponse::error(
                code: 140920,
                message: 'create booking order failed',
                status: 409,
                data: [
                    'detail' => $exception->getMessage(),
                    'reservation_no' => $reservationNo,
                ],
            );
        }

        $effectiveOrder = $createOrderResult['order'] ?? null;
        $effectiveOrderNo = $effectiveOrder instanceof OrderAggregate ? $effectiveOrder->orderNo : $orderNo;
        $effectiveOrderStatus = $effectiveOrder instanceof OrderAggregate ? strtoupper($effectiveOrder->status) : 'PENDING_PAYMENT';

        $paymentAlreadySucceeded = in_array($effectiveOrderStatus, [
            'PAID',
            'WAIT_USE',
            'IN_USE',
            'WAIT_FINAL_PAYMENT',
            'COMPLETING',
            'COMPLETED',
            'REFUNDING',
            'REFUNDED',
        ], true);

        if ($paymentAlreadySucceeded) {
            $latestTransaction = $this->paymentTransactionRepository->findLatestByOrderNo($effectiveOrderNo);
            if ($latestTransaction === null || $latestTransaction->status !== 'SUCCEEDED') {
                return ApiResponse::error(
                    code: 150500,
                    message: 'payment compensation failed',
                    status: 409,
                    data: [
                        'detail' => 'paid order missing successful payment transaction',
                        'order_no' => $effectiveOrderNo,
                        'reservation_no' => $reservationNo,
                    ],
                );
            }

            $paymentResult = $this->buildPaymentResultFromTransaction($latestTransaction);
            $markPaidResult = $this->orderApplicationService->refreshPaidAmountSnapshot($effectiveOrderNo, [
                'operator_type' => 'system',
                'operator_id' => $memberId,
                'occurred_at' => $latestTransaction->paidAt?->format('Y-m-d H:i:s') ?? now()->format('Y-m-d H:i:s'),
                'confirmed_amount' => $latestTransaction->confirmedAmount->toDecimalString(),
                'channel_paid_amount' => $latestTransaction->confirmedAmount->toDecimalString(),
                'payment_channel' => $latestTransaction->channelCode,
                'payment_method' => strtoupper($latestTransaction->channelCode),
                'payment_transaction_no' => $latestTransaction->paymentTransactionNo,
                'payment_order_no' => $latestTransaction->paymentOrderNo,
                'out_trade_no' => $latestTransaction->outTradeNo,
                'channel_trade_no' => $latestTransaction->channelTradeNo,
            ]);
        } else {
            try {
                $paymentResult = $this->orderPaymentService->createOrderPayment(
                    $effectiveOrderNo,
                    [
                        'amount' => $payableAmount,
                        'channel' => $channel,
                        'payer_id' => isset($validated['payer_id']) ? (string) $validated['payer_id'] : null,
                        'metadata' => [
                            'reservation_no' => $reservationNo,
                            'resource_type' => $validated['resource_type'] ?? 'booking',
                        ],
                    ],
                );
            } catch (\Throwable $exception) {
                return ApiResponse::error(
                    code: 150500,
                    message: 'create payment failed',
                    status: 409,
                    data: [
                        'detail' => $exception->getMessage(),
                        'order_no' => $effectiveOrderNo,
                        'reservation_no' => $reservationNo,
                    ],
                );
            }

            if (isset($paymentResult['payment_transaction']['payment_transaction_no'])) {
                $transactionNo = (string) $paymentResult['payment_transaction']['payment_transaction_no'];
                $existingTransaction = $this->paymentTransactionRepository->findByPaymentTransactionNo($transactionNo);

                if ($existingTransaction !== null) {
                    $updatedTransaction = new PaymentTransaction(
                        id: $existingTransaction->id,
                        paymentTransactionNo: $existingTransaction->paymentTransactionNo,
                        paymentOrderNo: $existingTransaction->paymentOrderNo,
                        businessType: $existingTransaction->businessType,
                        businessNo: $existingTransaction->businessNo,
                        orderNo: $existingTransaction->orderNo,
                        renewalNo: $existingTransaction->renewalNo,
                        channelCode: $existingTransaction->channelCode,
                        status: 'SUCCEEDED',
                        requestedAmount: $existingTransaction->requestedAmount,
                        confirmedAmount: \App\Shared\ValueObjects\Money::fromDecimal($payableAmount, $existingTransaction->requestedAmount->currency),
                        summaryAmount: \App\Shared\ValueObjects\Money::fromDecimal($payableAmount, $existingTransaction->requestedAmount->currency),
                        transactionNo: $existingTransaction->transactionNo,
                        outTradeNo: $existingTransaction->outTradeNo,
                        channelTradeNo: $existingTransaction->channelTradeNo,
                        payScene: $existingTransaction->payScene,
                        payerId: $existingTransaction->payerId,
                        idempotencyKey: $existingTransaction->idempotencyKey,
                        rawRequest: $existingTransaction->rawRequest,
                        rawResponse: [
                            'mode' => 'local_fake_success',
                            'reservation_no' => $reservationNo,
                            'order_no' => $effectiveOrderNo,
                        ],
                        paidAt: now()->toDateTimeImmutable(),
                        reconciledAt: $existingTransaction->reconciledAt,
                    );

                    $savedTransaction = $this->paymentTransactionRepository->save($updatedTransaction);
                    $paymentResult = $this->buildPaymentResultFromTransaction($savedTransaction) + [
                        'status' => $paymentResult['status'] ?? 'created',
                        'replayed' => $paymentResult['replayed'] ?? false,
                        'idempotency_key' => $paymentResult['idempotency_key'] ?? null,
                    ];
                }
            }

            $markPaidResult = $this->orderApplicationService->markPaid($effectiveOrderNo, [
                'operator_type' => 'user',
                'operator_id' => $memberId,
                'occurred_at' => now()->format('Y-m-d H:i:s'),
                'confirmed_amount' => $payableAmount,
                'channel_paid_amount' => $payableAmount,
                'payment_channel' => $channel,
                'payment_method' => strtoupper($channel),
                'payment_transaction_no' => $paymentResult['payment_transaction']['payment_transaction_no'] ?? null,
                'payment_order_no' => $paymentResult['payment_transaction']['payment_order_no'] ?? null,
                'out_trade_no' => $paymentResult['payment_transaction']['out_trade_no'] ?? null,
                'channel_trade_no' => $paymentResult['payment_transaction']['channel_trade_no'] ?? null,
            ]);
        }

        $latestOrderStatus = strtoupper((string) (DB::table('orders')->where('order_no', $effectiveOrderNo)->value('status') ?? ''));
        $waitUseResult = $latestOrderStatus === 'WAIT_USE'
            ? [
                'status' => 'replayed',
                'order_no' => $effectiveOrderNo,
                'message' => 'order already in wait_use',
            ]
            : $this->orderApplicationService->moveToWaitUse($effectiveOrderNo, [
                'operator_type' => 'system',
                'operator_id' => $memberId,
                'occurred_at' => now()->format('Y-m-d H:i:s'),
                'source' => 'local_fake_payment_after_paid',
            ]);

        DB::table('reservations')
            ->where('reservation_no', $reservationNo)
            ->update([
                'status' => 'booked',
                'paid_at' => now(),
                'converted_at' => now(),
                'payment_snapshot' => json_encode([
                    'channel' => $channel,
                    'status' => 'paid',
                    'order_no' => $effectiveOrderNo,
                    'payment_result' => $paymentResult,
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);

        DB::table('reservation_slots')
            ->where('reservation_no', $reservationNo)
            ->update([
                'status' => 'booked',
                'updated_at' => now(),
            ]);

        return ApiResponse::success([
            'reservation_no' => $reservationNo,
            'order_no' => $effectiveOrderNo,
            'payment_intent' => [
                'resource_type' => 'booking',
                'resource_no' => $effectiveOrderNo,
                'order_no' => $effectiveOrderNo,
                'reservation_no' => $reservationNo,
                'status' => $paymentResult['status'] ?? 'created',
                'pay_params' => $paymentResult['pay_params'] ?? [],
            ],
            'reservation' => [
                'reservation_no' => $reservationNo,
                'reservationNo' => $reservationNo,
                'order_id' => $effectiveOrderNo,
                'orderId' => $effectiveOrderNo,
                'game_order_id' => $effectiveOrderNo,
                'gameOrderId' => $effectiveOrderNo,
                'status' => 'BOOKED',
            ],
            'payment_result' => $paymentResult,
            'order_result' => $createOrderResult,
            'mark_paid_result' => $markPaidResult,
            'wait_use_result' => $waitUseResult,
        ], 'payment created', 201);
    }

    private function buildPriceSnapshot(int $storeId, int $roomId, string $startAt, string $endAt): array
    {
        $room = DB::table('rooms')
            ->leftJoin('room_types', 'room_types.id', '=', 'rooms.room_type_id')
            ->where('rooms.id', $roomId)
            ->select([
                'rooms.id',
                'rooms.name',
                'room_types.display_meta',
            ])
            ->first();

        $store = DB::table('stores')
            ->where('id', $storeId)
            ->select(['id', 'name'])
            ->first();

        $meta = is_string($room?->display_meta ?? null)
            ? json_decode((string) $room->display_meta, true)
            : [];
        if (! is_array($meta)) {
            $meta = [];
        }

        $unitPrice = max(0.01, (float) ($meta['legacy_base_price'] ?? 5));
        $durationMinutes = max(1, (int) round((strtotime($endAt) - strtotime($startAt)) / 60));
        $payableAmount = round($unitPrice * ($durationMinutes / 60), 2);

        return [
            'rule_id' => 'legacy-room-type-' . (int) ($room->id ?? $roomId),
            'room_name' => (string) ($room->name ?? ('Room #' . $roomId)),
            'store_name' => (string) ($store->name ?? ('Store #' . $storeId)),
            'current_price' => $unitPrice,
            'original_amount' => number_format($payableAmount, 2, '.', ''),
            'final_amount' => number_format($payableAmount, 2, '.', ''),
            'payable_amount' => number_format($payableAmount, 2, '.', ''),
            'duration_minutes' => $durationMinutes,
            'start_at' => date('Y-m-d H:i:s', strtotime($startAt)),
            'end_at' => date('Y-m-d H:i:s', strtotime($endAt)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonObject(mixed $payload): array
    {
        if (is_string($payload) && $payload !== '') {
            try {
                $decoded = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
                return is_array($decoded) ? $decoded : [];
            } catch (\Throwable) {
                return [];
            }
        }

        return is_array($payload) ? $payload : [];
    }

    private function resolveMemberId(Request $request): ?int
    {
        $headerUserId = $request->header('X-User-Id');
        if (is_string($headerUserId) && ctype_digit($headerUserId)) {
            return (int) $headerUserId;
        }

        $latestUserId = DB::table('users')->max('id');

        return $latestUserId !== null ? (int) $latestUserId : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPaymentResultFromTransaction(PaymentTransaction $transaction): array
    {
        return [
            'status' => 'replayed',
            'replayed' => true,
            'payment_transaction' => [
                'payment_transaction_no' => $transaction->paymentTransactionNo,
                'payment_order_no' => $transaction->paymentOrderNo,
                'business_type' => $transaction->businessType,
                'business_no' => $transaction->businessNo,
                'channel_code' => $transaction->channelCode,
                'status' => $transaction->status,
                'requested_amount' => $transaction->requestedAmount->toDecimalString(),
                'confirmed_amount' => $transaction->confirmedAmount->toDecimalString(),
                'summary_amount' => $transaction->summaryAmount->toDecimalString(),
                'out_trade_no' => $transaction->outTradeNo,
                'transaction_no' => $transaction->transactionNo,
                'channel_trade_no' => $transaction->channelTradeNo,
                'paid_at' => $transaction->paidAt?->format('Y-m-d H:i:s'),
            ],
            'pay_params' => is_array($transaction->rawResponse['pay_params'] ?? null)
                ? $transaction->rawResponse['pay_params']
                : [],
        ];
    }
}
