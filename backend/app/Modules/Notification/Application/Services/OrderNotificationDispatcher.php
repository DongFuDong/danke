<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application\Services;

use App\Modules\Booking\Domain\Events\BookingNearStart;
use App\Modules\Booking\Domain\Events\BookingStartDue;
use App\Modules\Order\Domain\Events\OrderCompleted;
use App\Modules\Order\Domain\Events\OrderPaid;
use App\Modules\Order\Domain\Events\OrderStarted;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

final class OrderNotificationDispatcher
{
    public const SCENE_USER_ORDER_CREATED = 'user_order_created';
    public const SCENE_USER_BOOKING_START_DAY = 'user_booking_start_day';
    public const SCENE_USER_BOOKING_NEAR_START = 'user_booking_near_start';
    public const SCENE_MERCHANT_ORDER_CREATED = 'merchant_order_created';
    public const SCENE_MERCHANT_ORDER_STARTED = 'merchant_order_started';
    public const SCENE_MERCHANT_ORDER_COMPLETED = 'merchant_order_completed';

    public function __construct(
        private readonly OfficialAccountConfigService $configService,
        private readonly OfficialAccountRecipientResolver $recipientResolver,
        private readonly OfficialAccountMessageService $messageService,
    ) {
    }

    public function dispatchUserOrderCreated(OrderPaid $event): void
    {
        $this->dispatchUserOrderScene(self::SCENE_USER_ORDER_CREATED, $event->orderNo);
    }

    public function dispatchMerchantOrderCreated(OrderPaid $event): void
    {
        $this->dispatchMerchantOrderScene(self::SCENE_MERCHANT_ORDER_CREATED, $event->orderNo);
    }

    public function dispatchMerchantOrderStarted(OrderStarted $event): void
    {
        $this->dispatchMerchantOrderScene(self::SCENE_MERCHANT_ORDER_STARTED, $event->orderNo);
    }

    public function dispatchMerchantOrderCompleted(OrderCompleted $event): void
    {
        $this->dispatchMerchantOrderScene(self::SCENE_MERCHANT_ORDER_COMPLETED, $event->orderNo);
    }

    public function dispatchUserBookingNearStart(BookingNearStart $event): void
    {
        $this->dispatchUserReservationScene(self::SCENE_USER_BOOKING_NEAR_START, $event->reservationNo, $event->context, 'near_start');
    }

    public function dispatchUserBookingStartDay(BookingStartDue $event): void
    {
        $this->dispatchUserReservationScene(self::SCENE_USER_BOOKING_START_DAY, $event->reservationNo, $event->context, 'start_day');
    }

    private function dispatchUserOrderScene(string $scene, string $orderNo): void
    {
        $context = $this->loadOrderContext($orderNo);
        if ($context === null) {
            $this->recordStandaloneSkip($scene, ['order_no' => $orderNo], 'order_context_not_found');
            return;
        }

        $templateId = $this->configService->templateId($scene);
        if ($templateId === '') {
            $this->recordStandaloneSkip($scene, $context, 'template_id_missing');
            return;
        }

        $recipients = $this->recipientResolver->resolveUserRecipients($context['member_id']);
        if ($recipients === []) {
            $this->recordStandaloneSkip($scene, $context, 'recipient_openid_missing');
            return;
        }

        foreach ($recipients as $recipient) {
            $this->deliverScene(
                scene: $scene,
                templateId: $templateId,
                context: $context,
                recipientType: 'user',
                recipient: $recipient,
                businessKey: $orderNo,
                idempotencyKey: sprintf('%s:order:%s:%s', $scene, $orderNo, $recipient['openid']),
            );
        }
    }

    private function dispatchMerchantOrderScene(string $scene, string $orderNo): void
    {
        $context = $this->loadOrderContext($orderNo);
        if ($context === null) {
            $this->recordStandaloneSkip($scene, ['order_no' => $orderNo], 'order_context_not_found');
            return;
        }

        $templateId = $this->configService->templateId($scene);
        if ($templateId === '') {
            $this->recordStandaloneSkip($scene, $context, 'template_id_missing');
            return;
        }

        $recipients = $this->recipientResolver->resolveMerchantRecipients($context['store_id']);
        if ($recipients === []) {
            $this->recordStandaloneSkip($scene, $context, 'merchant_recipient_missing');
            return;
        }

        foreach ($recipients as $recipient) {
            $this->deliverScene(
                scene: $scene,
                templateId: $templateId,
                context: $context,
                recipientType: 'merchant',
                recipient: $recipient,
                businessKey: $orderNo,
                idempotencyKey: sprintf('%s:order:%s:%s', $scene, $orderNo, $recipient['openid']),
            );
        }
    }

    /**
     * @param array<string, mixed> $eventContext
     */
    private function dispatchUserReservationScene(string $scene, string $reservationNo, array $eventContext, string $mode): void
    {
        $context = $this->loadReservationContext($reservationNo);
        if ($context === null) {
            $this->recordStandaloneSkip($scene, ['reservation_no' => $reservationNo], 'reservation_context_not_found');
            return;
        }

        $templateId = $this->configService->templateId($scene);
        if ($templateId === '') {
            $this->recordStandaloneSkip($scene, $context, 'template_id_missing');
            return;
        }

        $recipients = $this->recipientResolver->resolveUserRecipients($context['member_id']);
        if ($recipients === []) {
            $this->recordStandaloneSkip($scene, $context, 'recipient_openid_missing');
            return;
        }

        $idempotencySuffix = $mode === 'start_day'
            ? CarbonImmutable::parse((string) $context['start_at'])->format('Ymd')
            : CarbonImmutable::parse((string) $context['start_at'])->format('YmdHi');

        foreach ($recipients as $recipient) {
            $this->deliverScene(
                scene: $scene,
                templateId: $templateId,
                context: array_merge($context, ['event_context' => $eventContext]),
                recipientType: 'user',
                recipient: $recipient,
                businessKey: $reservationNo,
                idempotencyKey: sprintf('%s:reservation:%s:%s:%s', $scene, $reservationNo, $idempotencySuffix, $recipient['openid']),
            );
        }
    }

    /**
     * @param array<string, mixed> $context
     * @param array<string, mixed> $recipient
     */
    private function deliverScene(
        string $scene,
        string $templateId,
        array $context,
        string $recipientType,
        array $recipient,
        string $businessKey,
        string $idempotencyKey,
    ): void {
        $data = $this->buildTemplateData($scene, $context, $recipientType);

        $logId = $this->logsTableReady()
            ? $this->createPendingLog($scene, $recipientType, $recipient, $context, $businessKey, $templateId, $idempotencyKey)
            : null;

        if ($this->logsTableReady() && $logId === null) {
            return;
        }

        try {
            $result = $this->messageService->sendTemplateMessage(
                openid: (string) $recipient['openid'],
                templateId: $templateId,
                data: $data,
            );
        } catch (\Throwable $exception) {
            $result = [
                'ok' => false,
                'status' => 'failed',
                'reason' => 'official_account_dispatch_exception',
                'request_payload' => [
                    'touser' => (string) $recipient['openid'],
                    'template_id' => $templateId,
                    'data' => $data,
                ],
                'response_payload' => [
                    'message' => $exception->getMessage(),
                ],
            ];
        }

        if ($logId !== null) {
            $this->updateLogAfterDelivery($logId, $result);
            return;
        }

        Log::info('wechat notification dispatched without log table', [
            'scene' => $scene,
            'recipient_type' => $recipientType,
            'recipient_openid' => $recipient['openid'],
            'result' => $result,
        ]);
    }

    /**
     * @param array<string, mixed> $recipient
     * @param array<string, mixed> $context
     */
    private function createPendingLog(
        string $scene,
        string $recipientType,
        array $recipient,
        array $context,
        string $businessKey,
        string $templateId,
        string $idempotencyKey,
    ): ?int {
        try {
            return (int) DB::table('wechat_notification_logs')->insertGetId([
                'scene_code' => $scene,
                'recipient_type' => $recipientType,
                'recipient_ref_id' => $recipient['recipient_ref_id'] ?? null,
                'member_id' => $context['member_id'] ?? null,
                'merchant_user_id' => $recipient['merchant_user_id'] ?? null,
                'store_id' => $context['store_id'] ?? null,
                'room_id' => $context['room_id'] ?? null,
                'recipient_openid' => $recipient['openid'] ?? null,
                'recipient_unionid' => $recipient['unionid'] ?? null,
                'order_no' => $context['order_no'] ?? null,
                'reservation_no' => $context['reservation_no'] ?? null,
                'business_key' => $businessKey,
                'template_id' => $templateId,
                'idempotency_key' => $idempotencyKey,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'duplicate')) {
                return null;
            }

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $result
     */
    private function updateLogAfterDelivery(int $logId, array $result): void
    {
        DB::table('wechat_notification_logs')
            ->where('id', $logId)
            ->update([
                'status' => (string) ($result['status'] ?? 'failed'),
                'skip_reason' => $result['reason'] ?? null,
                'request_payload' => isset($result['request_payload'])
                    ? json_encode($result['request_payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
                    : null,
                'response_payload' => isset($result['response_payload'])
                    ? json_encode($result['response_payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
                    : null,
                'sent_at' => ($result['status'] ?? '') === 'sent' ? now() : null,
                'updated_at' => now(),
            ]);
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function buildTemplateData(string $scene, array $context, string $recipientType): array
    {
        $title = match ($scene) {
            self::SCENE_USER_ORDER_CREATED => '订单已创建',
            self::SCENE_USER_BOOKING_START_DAY => '今日预约提醒',
            self::SCENE_USER_BOOKING_NEAR_START => '预约即将开始',
            self::SCENE_MERCHANT_ORDER_CREATED => '收到新订单',
            self::SCENE_MERCHANT_ORDER_STARTED => '客户已到店',
            self::SCENE_MERCHANT_ORDER_COMPLETED => '订单已结束，请安排打扫',
            default => '业务通知',
        };

        $number = (string) ($context['order_no'] ?? $context['reservation_no'] ?? '-');
        $storeRoom = trim((string) ($context['store_name'] ?? '-')) . ' / ' . trim((string) ($context['room_name'] ?? '-'));
        $timeRange = $this->formatTimeRange($context['start_at'] ?? null, $context['end_at'] ?? null);
        $amount = $context['final_amount'] !== null && $context['final_amount'] !== ''
            ? '¥' . number_format((float) $context['final_amount'], 2, '.', '')
            : '-';
        $remark = $recipientType === 'merchant'
            ? '请及时跟进现场接待与房态处理。'
            : '请按预约时间到店，避免影响使用。';

        if ($scene === self::SCENE_MERCHANT_ORDER_COMPLETED) {
            $remark = '请尽快安排保洁，并确认房态恢复。';
        }

        return [
            'first' => ['value' => $title, 'color' => '#173177'],
            'keyword1' => ['value' => $number],
            'keyword2' => ['value' => $storeRoom],
            'keyword3' => ['value' => $timeRange],
            'keyword4' => ['value' => $amount],
            'remark' => ['value' => $remark],
        ];
    }

    /**
     * @param array<string, mixed> $context
     */
    private function recordStandaloneSkip(string $scene, array $context, string $reason): void
    {
        if (! $this->logsTableReady()) {
            Log::info('wechat notification skipped without log table', [
                'scene' => $scene,
                'reason' => $reason,
                'context' => $context,
            ]);
            return;
        }

        $businessKey = (string) ($context['order_no'] ?? $context['reservation_no'] ?? 'unknown');
        $idempotencyKey = sprintf('%s:skip:%s:%s', $scene, $businessKey, $reason);

        try {
            DB::table('wechat_notification_logs')->insert([
                'scene_code' => $scene,
                'recipient_type' => 'system',
                'recipient_ref_id' => null,
                'member_id' => $context['member_id'] ?? null,
                'merchant_user_id' => null,
                'store_id' => $context['store_id'] ?? null,
                'room_id' => $context['room_id'] ?? null,
                'recipient_openid' => null,
                'recipient_unionid' => null,
                'order_no' => $context['order_no'] ?? null,
                'reservation_no' => $context['reservation_no'] ?? null,
                'business_key' => $businessKey,
                'template_id' => $this->configService->templateId($scene) ?: null,
                'idempotency_key' => $idempotencyKey,
                'status' => 'skipped',
                'skip_reason' => $reason,
                'response_payload' => json_encode([
                    'reason' => $reason,
                    'context' => $context,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable) {
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadOrderContext(string $orderNo): ?array
    {
        if (! Schema::hasTable('orders')) {
            return null;
        }

        $row = DB::table('orders')
            ->leftJoin('reservations', 'reservations.reservation_no', '=', 'orders.reservation_no')
            ->leftJoin('stores', 'stores.id', '=', 'orders.store_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'orders.room_id')
            ->where('orders.order_no', $orderNo)
            ->select([
                'orders.order_no',
                'orders.reservation_no',
                'orders.member_id',
                'orders.store_id',
                'orders.room_id',
                'orders.final_amount',
                'orders.status',
                'orders.ordered_at',
                'orders.paid_at',
                'orders.completed_at',
                'reservations.start_at',
                'reservations.end_at',
                'stores.name as store_name',
                'rooms.name as room_name',
            ])
            ->first();

        if ($row === null) {
            return null;
        }

        return [
            'order_no' => (string) $row->order_no,
            'reservation_no' => $row->reservation_no ? (string) $row->reservation_no : null,
            'member_id' => $row->member_id !== null ? (int) $row->member_id : null,
            'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
            'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
            'final_amount' => $row->final_amount !== null ? (string) $row->final_amount : null,
            'status' => $row->status ? (string) $row->status : null,
            'ordered_at' => $row->ordered_at ? (string) $row->ordered_at : null,
            'paid_at' => $row->paid_at ? (string) $row->paid_at : null,
            'completed_at' => $row->completed_at ? (string) $row->completed_at : null,
            'start_at' => $row->start_at ? (string) $row->start_at : null,
            'end_at' => $row->end_at ? (string) $row->end_at : null,
            'store_name' => $row->store_name ? (string) $row->store_name : ('Store #' . (int) ($row->store_id ?? 0)),
            'room_name' => $row->room_name ? (string) $row->room_name : ('Room #' . (int) ($row->room_id ?? 0)),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadReservationContext(string $reservationNo): ?array
    {
        if (! Schema::hasTable('reservations')) {
            return null;
        }

        $row = DB::table('reservations')
            ->leftJoin('stores', 'stores.id', '=', 'reservations.store_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'reservations.room_id')
            ->where('reservations.reservation_no', $reservationNo)
            ->select([
                'reservations.reservation_no',
                'reservations.member_id',
                'reservations.store_id',
                'reservations.room_id',
                'reservations.status',
                'reservations.start_at',
                'reservations.end_at',
                'stores.name as store_name',
                'rooms.name as room_name',
            ])
            ->first();

        if ($row === null) {
            return null;
        }

        return [
            'order_no' => null,
            'reservation_no' => (string) $row->reservation_no,
            'member_id' => $row->member_id !== null ? (int) $row->member_id : null,
            'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
            'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
            'final_amount' => null,
            'status' => $row->status ? (string) $row->status : null,
            'start_at' => $row->start_at ? (string) $row->start_at : null,
            'end_at' => $row->end_at ? (string) $row->end_at : null,
            'store_name' => $row->store_name ? (string) $row->store_name : ('Store #' . (int) ($row->store_id ?? 0)),
            'room_name' => $row->room_name ? (string) $row->room_name : ('Room #' . (int) ($row->room_id ?? 0)),
        ];
    }

    private function formatTimeRange(mixed $startAt, mixed $endAt): string
    {
        $start = is_string($startAt) && $startAt !== ''
            ? CarbonImmutable::parse($startAt)->format('Y-m-d H:i')
            : '-';
        $end = is_string($endAt) && $endAt !== ''
            ? CarbonImmutable::parse($endAt)->format('Y-m-d H:i')
            : '-';

        return $start . ' ~ ' . $end;
    }

    private function logsTableReady(): bool
    {
        return Schema::hasTable('wechat_notification_logs');
    }
}
