<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Application\Services;

use App\Modules\OrderCenter\Domain\Contracts\OrderEventRepository;
use App\Modules\OrderCenter\Domain\Contracts\OrderItemRepository;
use App\Modules\OrderCenter\Domain\Contracts\OrderOperationLogRepository;
use App\Modules\OrderCenter\Domain\Contracts\OrderRepository;
use App\Modules\OrderCenter\Domain\Contracts\OrderStateLogRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderAggregate;
use App\Modules\OrderCenter\Domain\Entities\OrderAmountSnapshot;
use App\Modules\OrderCenter\Domain\Entities\OrderEvent;
use App\Modules\OrderCenter\Domain\Entities\OrderItem;
use App\Modules\OrderCenter\Domain\Entities\OrderOperationLog;
use App\Modules\OrderCenter\Domain\Entities\OrderRenewal;
use App\Modules\OrderCenter\Domain\Entities\OrderStateLog;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderEventRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderItemRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderOperationLogRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderStateLogRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderEventRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderItemRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderOperationLogRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderStateLogRepository;
use DateTimeImmutable;
use Illuminate\Container\Container;

class OrderQueryService
{
    public function __construct(
        private ?OrderRepository $orderRepository = null,
        private ?OrderItemRepository $orderItemRepository = null,
        private ?OrderEventRepository $orderEventRepository = null,
        private ?OrderStateLogRepository $orderStateLogRepository = null,
        private ?OrderOperationLogRepository $orderOperationLogRepository = null,
    ) {
        $this->orderRepository ??= $this->resolveDefaultOrderRepository();
        $this->orderItemRepository ??= $this->resolveDefaultOrderItemRepository();
        $this->orderEventRepository ??= $this->resolveDefaultOrderEventRepository();
        $this->orderStateLogRepository ??= $this->resolveDefaultOrderStateLogRepository();
        $this->orderOperationLogRepository ??= $this->resolveDefaultOrderOperationLogRepository();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listOrders(array $filters = []): array
    {
        $items = $this->orderRepository->search($filters);

        return [
            'module' => 'OrderCenter',
            'surface' => 'backoffice_order_list',
            'action' => 'list_orders',
            'status' => 'ready',
            'filters' => $filters,
            'items' => array_map(fn (OrderAggregate $order): array => $this->buildOrderSummary($order), $items),
            'meta' => [
                'current_page' => (int) ($filters['page'] ?? 1),
                'page_size' => (int) ($filters['page_size'] ?? 20),
                'total' => count($items),
                'total_pages' => 1,
            ],
            'message' => 'Orders loaded from the persisted order repository.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getOrderDetail(string $orderNo): array
    {
        $order = $this->orderRepository->findByOrderNo($orderNo);

        if ($order === null) {
            return [
                'module' => 'OrderCenter',
                'surface' => 'backoffice_order_detail',
                'action' => 'order_detail',
                'status' => 'not_found',
                'order_no' => $orderNo,
                'detail' => null,
                'message' => 'Order detail was not found.',
            ];
        }

        $items = $this->orderItemRepository->listByOrderNo($orderNo);
        $events = $this->orderEventRepository->listByOrderNo($orderNo);
        $stateLogs = $this->orderStateLogRepository->listByOrderNo($orderNo);
        $operationLogs = $this->orderOperationLogRepository->listByOrderNo($orderNo);

        $orderWithItems = new OrderAggregate(
            id: $order->id,
            orderNo: $order->orderNo,
            orderType: $order->orderType,
            status: $order->status,
            memberId: $order->memberId,
            merchantId: $order->merchantId,
            storeId: $order->storeId,
            roomId: $order->roomId,
            amountSnapshot: $order->amountSnapshot,
            items: $items,
            renewals: $order->renewals,
            createdAt: $order->createdAt,
            paidAt: $order->paidAt,
            completedAt: $order->completedAt,
            legacySourceTable: $order->legacySourceTable,
            legacySourceId: $order->legacySourceId,
            meta: $order->meta,
            bookingLockNo: $order->bookingLockNo,
            reservationNo: $order->reservationNo,
            sourceNo: $order->sourceNo,
            sourceChannel: $order->sourceChannel,
            idempotencyKey: $order->idempotencyKey,
        );

        $detail = $this->buildOrderDetail($orderWithItems, $events, $stateLogs, $operationLogs);

        return [
            'module' => 'OrderCenter',
            'surface' => 'backoffice_order_detail',
            'action' => 'order_detail',
            'status' => 'ready',
            'order_no' => $orderNo,
            'detail' => $detail,
            'detail_model' => $detail,
            'message' => 'Order detail loaded from persisted order, item, event, and state log repositories.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function listRenewalRecords(string $orderNo): array
    {
        return [
            'module' => 'OrderCenter',
            'surface' => 'backoffice_order_detail',
            'action' => 'list_order_renewals',
            'status' => 'ready',
            'order_no' => $orderNo,
            'items' => [
                $this->buildRenewalRecord($orderNo, 'RN-' . $orderNo),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function listRefundRecords(string $orderNo): array
    {
        return [
            'module' => 'OrderCenter',
            'surface' => 'backoffice_order_detail',
            'action' => 'list_order_refunds',
            'status' => 'ready',
            'order_no' => $orderNo,
            'items' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function listEventRecords(string $orderNo): array
    {
        $events = $this->orderEventRepository->listByOrderNo($orderNo);

        return [
            'module' => 'OrderCenter',
            'surface' => 'backoffice_order_detail',
            'action' => 'list_order_events',
            'status' => 'ready',
            'order_no' => $orderNo,
            'items' => array_map(fn (OrderEvent $event): array => $this->buildEventRecord($event), $events),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function listDeviceActions(string $orderNo): array
    {
        return [
            'module' => 'OrderCenter',
            'surface' => 'backoffice_order_detail',
            'action' => 'list_order_device_actions',
            'status' => 'ready',
            'order_no' => $orderNo,
            'items' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function listShareRecords(string $orderNo): array
    {
        return [
            'module' => 'OrderCenter',
            'surface' => 'backoffice_order_detail',
            'action' => 'list_order_share_records',
            'status' => 'ready',
            'order_no' => $orderNo,
            'items' => [],
        ];
    }

    private function buildOrderSummary(OrderAggregate $order): array
    {
        return [
            'order_no' => $order->orderNo,
            'order_type' => $order->orderType,
            'status' => $order->status,
            'status_text' => $this->mapStatusText($order->status),
            'store_name' => $order->meta['store_name'] ?? ('Store #' . (string) $order->storeId),
            'room_name' => $order->meta['room_name'] ?? ('Room #' . (string) $order->roomId),
            'payment_method' => $order->meta['payment_method'] ?? 'UNPAID',
            'created_at' => $order->createdAt?->format('Y-m-d H:i:s'),
            'started_at' => $order->paidAt?->format('Y-m-d H:i:s'),
            'completed_at' => $order->completedAt?->format('Y-m-d H:i:s'),
            'amounts' => $this->buildAmountInfo($order->amountSnapshot),
            'booking_lock_no' => $order->bookingLockNo,
            'reservation_no' => $order->reservationNo,
            'source_channel' => $order->sourceChannel,
            'available_actions' => ['detail', 'refund'],
        ];
    }

    /**
     * @param list<OrderEvent> $events
     * @param list<OrderStateLog> $stateLogs
     * @param list<OrderOperationLog> $operationLogs
     * @return array<string, mixed>
     */
    private function buildOrderDetail(
        OrderAggregate $order,
        array $events,
        array $stateLogs,
        array $operationLogs,
    ): array {
        return [
            'order_no' => $order->orderNo,
            'order_type' => $order->orderType,
            'status' => $order->status,
            'status_text' => $this->mapStatusText($order->status),
            'basic_info' => [
                'store_name' => $order->meta['store_name'] ?? ('Store #' . (string) $order->storeId),
                'room_name' => $order->meta['room_name'] ?? ('Room #' . (string) $order->roomId),
                'payment_method' => $order->meta['payment_method'] ?? 'UNPAID',
                'member_id' => $order->memberId,
                'merchant_id' => $order->merchantId,
                'booking_lock_no' => $order->bookingLockNo,
                'reservation_no' => $order->reservationNo,
                'source_no' => $order->sourceNo,
                'source_channel' => $order->sourceChannel,
                'legacy_source_table' => $order->legacySourceTable,
                'legacy_source_id' => $order->legacySourceId,
            ],
            'amount_info' => $this->buildAmountInfo($order->amountSnapshot),
            'items' => array_map(fn (OrderItem $item): array => $this->buildOrderItemRecord($item), $order->items),
            'status_timeline' => array_map(fn (OrderStateLog $log): array => $this->buildTimelineFromStateLog($log), $stateLogs),
            'renewal_records' => [],
            'refund_records' => [],
            'event_records' => array_map(fn (OrderEvent $event): array => $this->buildEventRecord($event), $events),
            'operation_logs' => array_map(fn (OrderOperationLog $log): array => $this->buildOperationLogRecord($log), $operationLogs),
            'device_actions' => [],
            'share_visitors' => [],
            'share_records' => [],
            'available_actions' => ['refund'],
        ];
    }

    private function buildOrderItemRecord(OrderItem $item): array
    {
        return [
            'item_id' => $item->id,
            'item_type' => $item->itemType,
            'resource_id' => $item->resourceId,
            'resource_name' => $item->resourceName,
            'room_id' => $item->roomId,
            'start_at' => $item->startAt?->format('Y-m-d H:i:s'),
            'end_at' => $item->endAt?->format('Y-m-d H:i:s'),
            'quantity' => $item->quantity,
            'unit_price' => number_format((float) $item->unitPrice, 2, '.', ''),
            'line_amount' => number_format((float) $item->lineAmount, 2, '.', ''),
            'source_channel' => $item->sourceChannel,
            'price_snapshot' => $item->priceSnapshot,
            'meta' => $item->meta,
        ];
    }

    private function buildAmountInfo(?OrderAmountSnapshot $snapshot = null): array
    {
        $snapshot ??= new OrderAmountSnapshot();

        return [
            'currency' => $snapshot->currency,
            'original_amount' => $snapshot->originalAmount,
            'list_price_amount' => $snapshot->listPriceAmount,
            'discount_amount' => $snapshot->discountAmount,
            'coupon_amount' => $snapshot->couponAmount,
            'benefit_writeoff_amount' => $snapshot->benefitWriteoffAmount,
            'free_duration_deduct_amount' => $snapshot->freeDurationDeductAmount,
            'coupon_deduct_amount' => $snapshot->couponDeductAmount,
            'gift_balance_paid_amount' => $snapshot->giftBalancePaidAmount,
            'principal_balance_paid_amount' => $snapshot->principalBalancePaidAmount,
            'wallet_principal_amount' => $snapshot->walletPrincipalAmount,
            'wallet_gift_amount' => $snapshot->walletGiftAmount,
            'channel_paid_amount' => $snapshot->channelPaidAmount,
            'payable_amount' => $snapshot->payableAmount,
            'paid_amount' => $snapshot->paidAmount,
            'refund_amount' => $snapshot->refundAmount,
            'final_amount' => $snapshot->finalAmount,
            'summary_amount' => $snapshot->summaryAmount,
            'breakdown' => $snapshot->breakdown,
        ];
    }

    private function buildTimelineFromStateLog(OrderStateLog $log): array
    {
        return [
            'key' => $log->logNo,
            'title' => $log->action,
            'status' => $log->toState,
            'status_text' => $this->mapStatusText($log->toState),
            'occurred_at' => $log->occurredAt->format('Y-m-d H:i:s'),
            'operator_name' => $log->meta['operator_name'] ?? 'system',
            'note' => $log->stateMachine,
            'payload' => $log->context,
        ];
    }

    private function buildRenewalRecord(string $orderNo, string $renewalNo): array
    {
        $renewal = new OrderRenewal(
            id: null,
            orderNo: $orderNo,
            renewalNo: $renewalNo,
            status: 'PAID',
            startAt: new DateTimeImmutable('2026-06-05 14:00:00'),
            endAt: new DateTimeImmutable('2026-06-05 15:00:00'),
            amountSnapshot: new OrderAmountSnapshot(
                snapshotType: 'renewal',
                originalAmount: '20.00',
                payableAmount: '20.00',
                paidAmount: '20.00',
                finalAmount: '20.00',
                summaryAmount: '20.00',
                channelPaidAmount: '20.00',
            ),
        );

        return [
            'renewal_no' => $renewal->renewalNo,
            'status' => $renewal->status,
            'status_text' => $this->mapStatusText($renewal->status),
            'start_at' => $renewal->startAt?->format('Y-m-d H:i:s'),
            'end_at' => $renewal->endAt?->format('Y-m-d H:i:s'),
            'duration_minutes' => 60,
            'amounts' => $this->buildAmountInfo($renewal->amountSnapshot),
        ];
    }

    private function buildEventRecord(OrderEvent $event): array
    {
        return [
            'event_no' => $event->eventNo ?? ('EVT-' . strtoupper(substr(md5($event->orderNo . ':' . $event->eventName), 0, 8))),
            'event_name' => $event->eventName,
            'event_title' => $event->payload['title'] ?? $event->eventName,
            'occurred_at' => $event->occurredAt->format('Y-m-d H:i:s'),
            'operator_name' => $event->meta['operator_name'] ?? 'system',
            'note' => $event->meta['note'] ?? null,
            'payload' => $event->payload,
        ];
    }

    private function buildOperationLogRecord(OrderOperationLog $log): array
    {
        return [
            'operation_no' => $log->operationNo,
            'operation_type' => $log->operationType,
            'operator_type' => $log->operatorType,
            'operator_id' => $log->operatorId,
            'occurred_at' => $log->occurredAt->format('Y-m-d H:i:s'),
            'payload' => $log->payload,
            'meta' => $log->meta,
        ];
    }

    private function mapStatusText(string $status): string
    {
        return match (strtoupper($status)) {
            'CREATED' => 'created',
            'PENDING_PAYMENT' => 'pending_payment',
            'PAID' => 'paid',
            'WAIT_USE' => 'wait_use',
            'IN_USE' => 'in_use',
            'WAIT_FINAL_PAYMENT' => 'wait_final_payment',
            'COMPLETING' => 'completing',
            'COMPLETED' => 'completed',
            'CANCELLED' => 'cancelled',
            'REFUNDING' => 'refunding',
            'REFUNDED' => 'refunded',
            'EXCEPTION' => 'exception',
            default => 'unknown',
        };
    }

    private function resolveDefaultOrderRepository(): OrderRepository
    {
        if ($this->containerHas('db')) {
            return new EloquentOrderRepository();
        }

        return new InMemoryOrderRepository();
    }

    private function resolveDefaultOrderItemRepository(): OrderItemRepository
    {
        if ($this->containerHas('db')) {
            return new EloquentOrderItemRepository();
        }

        return new InMemoryOrderItemRepository();
    }

    private function resolveDefaultOrderEventRepository(): OrderEventRepository
    {
        if ($this->containerHas('db')) {
            return new EloquentOrderEventRepository();
        }

        return new InMemoryOrderEventRepository();
    }

    private function resolveDefaultOrderStateLogRepository(): OrderStateLogRepository
    {
        if ($this->containerHas('db')) {
            return new EloquentOrderStateLogRepository();
        }

        return new InMemoryOrderStateLogRepository();
    }

    private function resolveDefaultOrderOperationLogRepository(): OrderOperationLogRepository
    {
        if ($this->containerHas('db')) {
            return new EloquentOrderOperationLogRepository();
        }

        return new InMemoryOrderOperationLogRepository();
    }

    private function containerHas(string $abstract): bool
    {
        $container = Container::getInstance();

        return $container instanceof Container && $container->bound($abstract);
    }
}
