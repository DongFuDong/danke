<?php

declare(strict_types=1);

namespace App\Modules\Order\Application\Services;

use App\Modules\Billing\Application\Services\BillingCalculator;
use App\Modules\Billing\Application\Services\BillingSnapshotService;
use App\Modules\Billing\Application\Services\OrderAmountSnapshotPersistenceService;
use App\Modules\Booking\Application\Services\BookingLockService;
use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\OrderCenter\Application\Services\OrderApplicationService as OrderCenterWriteService;
use App\Modules\OrderCenter\Application\Services\OrderOperationLogRecorder;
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
use App\Modules\Room\Application\Services\OrderRoomStateCoordinator;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class OrderApplicationService
{
    public function __construct(
        private ?OrderRepository $orderRepository = null,
        private ?OrderItemRepository $orderItemRepository = null,
        private ?OrderEventRepository $orderEventRepository = null,
        private ?OrderStateLogRepository $orderStateLogRepository = null,
        private ?OrderOperationLogRepository $orderOperationLogRepository = null,
        private ?OrderCenterWriteService $orderCenterWriteService = null,
        private ?OrderOperationLogRecorder $orderOperationLogRecorder = null,
        private ?BillingCalculator $billingCalculator = null,
        private ?BillingSnapshotService $billingSnapshotService = null,
        private ?OrderAmountSnapshotPersistenceService $orderAmountSnapshotPersistenceService = null,
        private ?BookingLockService $bookingLockService = null,
        private ?OrderRoomStateCoordinator $orderRoomStateCoordinator = null,
    ) {
        $this->orderRepository ??= $this->resolveDefaultOrderRepository();
        $this->orderItemRepository ??= $this->resolveDefaultOrderItemRepository();
        $this->orderEventRepository ??= $this->resolveDefaultOrderEventRepository();
        $this->orderStateLogRepository ??= $this->resolveDefaultOrderStateLogRepository();
        $this->orderOperationLogRepository ??= $this->resolveDefaultOrderOperationLogRepository();
        $this->orderCenterWriteService ??= new OrderCenterWriteService(
            orderRepository: $this->orderRepository,
            orderItemRepository: $this->orderItemRepository,
        );
        $this->orderOperationLogRecorder ??= new OrderOperationLogRecorder($this->orderOperationLogRepository);
        $this->billingCalculator ??= $this->resolveDefaultBillingCalculator();
        $this->billingSnapshotService ??= $this->resolveDefaultBillingSnapshotService();
        $this->orderAmountSnapshotPersistenceService ??= $this->resolveDefaultOrderAmountSnapshotPersistenceService();
        $this->bookingLockService ??= $this->resolveDefaultBookingLockService();
        $this->orderRoomStateCoordinator ??= $this->resolveDefaultOrderRoomStateCoordinator();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listOrders(array $filters = [], string $scope = 'user'): array
    {
        $items = $this->orderRepository->search($filters);

        return [
            'module' => 'Order',
            'scope' => $scope,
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
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getOrderDetail(string $orderNo, string $scope = 'user'): array
    {
        $order = $this->orderRepository->findByOrderNo($orderNo);

        if ($order === null) {
            return [
                'module' => 'Order',
                'scope' => $scope,
                'action' => 'get_order_detail',
                'status' => 'not_found',
                'order_no' => $orderNo,
                'detail' => null,
            ];
        }

        $items = $this->orderItemRepository->listByOrderNo($orderNo);
        $events = $this->orderEventRepository->listByOrderNo($orderNo);
        $stateLogs = $this->orderStateLogRepository->listByOrderNo($orderNo);
        $operationLogs = $this->orderOperationLogRepository->listByOrderNo($orderNo);

        return [
            'module' => 'Order',
            'scope' => $scope,
            'action' => 'get_order_detail',
            'status' => 'ready',
            'order_no' => $orderNo,
            'detail' => $this->buildOrderDetail($order, $items, $events, $stateLogs, $operationLogs),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createOrder(array $payload): array
    {
        $preparedPayload = $this->prepareCreateOrderPayload($payload);
        $result = $this->orderCenterWriteService->createBookingOrder($preparedPayload);

        $snapshotId = $preparedPayload['_billing_snapshot_id'] ?? null;
        if (is_string($snapshotId) && $snapshotId !== '') {
            $result['billing_snapshot'] = $this->billingSnapshotService?->find($snapshotId);
        }

        if (isset($preparedPayload['price_snapshot']) && is_array($preparedPayload['price_snapshot'])) {
            $result['order_amount_snapshot'] = $preparedPayload['price_snapshot'];
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function cancelOrder(string $orderNo, array $context = []): array
    {
        $order = $this->requireOrder($orderNo);

        if (! in_array($order->status, [
            OrderStatus::PENDING_PAYMENT->value,
            OrderStatus::PAID->value,
            OrderStatus::WAIT_USE->value,
        ], true)) {
            throw new \DomainException(sprintf(
                'Order "%s" in status "%s" cannot be cancelled.',
                $orderNo,
                $order->status
            ));
        }

        $result = $this->orderCenterWriteService->cancelOrder($orderNo, $context + [
            'operation_scope' => 'order_module',
        ]);

        $lockRelease = $this->releaseBookingLockForOrder($result['order'], $context);
        $roomRelease = $this->releaseRoomHoldForCancelledOrder($result['order'], $context);

        $operationLog = $this->orderOperationLogRecorder->record(
            orderNo: $orderNo,
            operationType: 'cancel_order',
            operatorType: (string) ($context['operator_type'] ?? 'user'),
            operatorId: isset($context['operator_id']) ? (int) $context['operator_id'] : null,
            payload: [
                'before_status' => $order->status,
                'after_status' => $result['order']->status,
                'booking_lock_release_status' => $lockRelease['status'] ?? null,
                'room_release_status' => $roomRelease['status'] ?? null,
            ],
            meta: $context,
        );

        $result['booking_lock_release'] = $lockRelease;
        $result['room_state_release'] = $roomRelease;
        $result['order_operation_log'] = $operationLog;

        return $result;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function markPaid(string $orderNo, array $context = []): array
    {
        $result = $this->orderCenterWriteService->markPaid($orderNo, $context + [
            'operation_scope' => 'order_module',
        ]);

        $paymentSnapshot = $this->syncPaidAmountSnapshot($result['order'], $context);
        if ($paymentSnapshot !== null) {
            $result['order'] = $paymentSnapshot['order'];
            $result['billing_snapshot'] = [
                'current' => $this->buildAmountInfo($paymentSnapshot['order']->amountSnapshot),
                'created' => null,
                'settlement' => null,
                'placeholder' => false,
            ];
            $result['order_amount_snapshot'] = $paymentSnapshot['snapshot'];
        }

        $result['booking_lock_promote'] = $this->promoteBookingLockForOrder(
            $result['order'],
            $context,
        );
        $this->dispatchDomainEvent($result);

        return $result;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function startOrder(string $orderNo, array $context = []): array
    {
        $result = $this->orderCenterWriteService->startOrder($orderNo, $context + [
            'operation_scope' => 'order_module',
        ]);

        $this->dispatchDomainEvent($result);

        return $result;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function moveToWaitUse(string $orderNo, array $context = []): array
    {
        $result = $this->orderCenterWriteService->moveToWaitUse($orderNo, $context + [
            'operation_scope' => 'order_module',
        ]);

        $this->dispatchDomainEvent($result);

        return $result;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function refreshPaidAmountSnapshot(string $orderNo, array $context = []): array
    {
        $order = $this->requireOrder($orderNo);
        $paymentSnapshot = $this->syncPaidAmountSnapshot($order, $context);

        if ($paymentSnapshot === null) {
            return [
                'module' => 'Order',
                'action' => 'refresh_paid_amount_snapshot',
                'status' => 'skipped',
                'order' => $order,
                'message' => 'paid amount snapshot refresh skipped',
            ];
        }

        return [
            'module' => 'Order',
            'action' => 'refresh_paid_amount_snapshot',
            'status' => 'ready',
            'order' => $paymentSnapshot['order'],
            'order_amount_snapshot' => $paymentSnapshot['snapshot'],
            'message' => 'paid amount snapshot refreshed',
        ];
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function rollbackStartFailure(string $orderNo, array $context = []): array
    {
        $order = $this->requireOrder($orderNo);

        if ($order->status === OrderStatus::WAIT_USE->value) {
            return [
                'module' => 'Order',
                'action' => 'rollback_start_failure',
                'status' => 'replayed',
                'order' => $order,
                'message' => 'Order start failure rollback already applied.',
            ];
        }

        if ($order->status !== OrderStatus::IN_USE->value) {
            return [
                'module' => 'Order',
                'action' => 'rollback_start_failure',
                'status' => 'skipped',
                'order' => $order,
                'message' => 'Order start failure rollback skipped because the order is no longer in use.',
            ];
        }

        $result = $this->orderCenterWriteService->rollbackStartFailure($orderNo, $context + [
            'operation_scope' => 'order_module',
        ]);

        $roomRollback = [
            'status' => 'skipped',
            'room_id' => $result['order']->roomId,
        ];

        if ($result['order']->roomId !== null && $this->orderRoomStateCoordinator !== null) {
            $this->orderRoomStateCoordinator->moveBackToWaitUse(
                roomId: $result['order']->roomId,
                orderId: $result['order']->id,
                context: [
                    'order_no' => $result['order']->orderNo,
                    'reason' => $context['reason'] ?? 'device_start_failure',
                    'source' => $context['source'] ?? 'device_compensation',
                ],
            );

            $roomRollback = [
                'status' => 'rolled_back',
                'room_id' => $result['order']->roomId,
            ];
        }

        $operationLog = $this->orderOperationLogRecorder->record(
            orderNo: $orderNo,
            operationType: 'rollback_start_failure',
            operatorType: (string) ($context['operator_type'] ?? 'system'),
            operatorId: isset($context['operator_id']) ? (int) $context['operator_id'] : null,
            payload: [
                'before_status' => $order->status,
                'after_status' => $result['order']->status,
                'reason' => $context['reason'] ?? null,
                'room_rollback_status' => $roomRollback['status'],
            ],
            meta: $context,
        );

        $result['room_state_rollback'] = $roomRollback;
        $result['order_operation_log'] = $operationLog;

        return $result;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function confirmFinish(string $orderNo, array $context = []): array
    {
        $result = $this->orderCenterWriteService->confirmFinish($orderNo, $context + [
            'operation_scope' => 'order_module',
        ]);

        $this->dispatchDomainEvent($result);

        return $result;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function requestRefund(string $orderNo, array $context = []): array
    {
        $result = $this->orderCenterWriteService->requestRefund($orderNo, $context + [
            'operation_scope' => 'order_module',
        ]);

        $this->dispatchDomainEvent($result);

        return $result;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function refundOrder(string $orderNo, array $context = []): array
    {
        $result = $this->orderCenterWriteService->refundOrder($orderNo, $context + [
            'operation_scope' => 'order_module',
        ]);

        $this->dispatchDomainEvent($result);

        return $result;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function completeOrder(string $orderNo, array $context = []): array
    {
        $order = $this->requireOrder($orderNo);

        if (! in_array($order->status, [
            OrderStatus::WAIT_FINAL_PAYMENT->value,
            OrderStatus::COMPLETING->value,
        ], true)) {
            throw new \DomainException(sprintf(
                'Order "%s" in status "%s" cannot be completed.',
                $orderNo,
                $order->status
            ));
        }

        $result = $this->orderCenterWriteService->completeOrder($orderNo, $context + [
            'operation_scope' => 'order_module',
        ]);

        $settlement = $this->captureSettlementForOrder($orderNo, $result['order'], $context);
        if ($settlement !== null) {
            $result['order'] = $settlement['order'];
            $result['billing_snapshot'] = $settlement['billing_snapshot'];
            $result['settlement_amount_snapshot'] = $settlement['order_amount_snapshot'];
        }

        $operationLog = $this->orderOperationLogRecorder->record(
            orderNo: $orderNo,
            operationType: 'complete_order',
            operatorType: (string) ($context['operator_type'] ?? 'system'),
            operatorId: isset($context['operator_id']) ? (int) $context['operator_id'] : null,
            payload: [
                'before_status' => $order->status,
                'after_status' => $result['order']->status,
                'billing_snapshot_id' => $result['billing_snapshot']['billing_snapshot_id'] ?? null,
            ],
            meta: $context,
        );

        $result['order_operation_log'] = $operationLog;

        $this->dispatchDomainEvent($result);

        return $result;
    }

    /**
     * @param list<OrderItem> $items
     * @param list<OrderEvent> $events
     * @param list<OrderStateLog> $stateLogs
     * @param list<OrderOperationLog> $operationLogs
     * @return array<string, mixed>
     */
    private function buildOrderDetail(
        OrderAggregate $order,
        array $items,
        array $events,
        array $stateLogs,
        array $operationLogs,
    ): array {
        $stateTimeline = array_map(fn (OrderStateLog $log): array => $this->buildStateLogRecord($log), $stateLogs);
        $meta = is_array($order->meta) ? $order->meta : [];
        $createdPriceSnapshot = is_array($meta['price_snapshot'] ?? null) ? $meta['price_snapshot'] : [];
        $settlementPriceSnapshot = is_array($meta['settlement_price_snapshot'] ?? null) ? $meta['settlement_price_snapshot'] : [];
        $createdBillingSnapshotId = $meta['billing_snapshot_id'] ?? $createdPriceSnapshot['billing_snapshot_id'] ?? null;
        $settlementBillingSnapshotId = $meta['settlement_billing_snapshot_id'] ?? $settlementPriceSnapshot['billing_snapshot_id'] ?? null;
        $firstItem = $items[0] ?? null;

        return [
            'order_no' => $order->orderNo,
            'order_type' => $order->orderType,
            'status' => $order->status,
            'status_text' => $this->mapStatusText($order->status),
            'basic_info' => [
                'order_no' => $order->orderNo,
                'order_type' => $order->orderType,
                'status' => $order->status,
                'status_text' => $this->mapStatusText($order->status),
                'member_id' => $order->memberId,
                'merchant_id' => $order->merchantId,
                'store_id' => $order->storeId,
                'room_id' => $order->roomId,
                'store_name' => $order->meta['store_name'] ?? ('Store #' . (string) $order->storeId),
                'room_name' => $order->meta['room_name'] ?? ('Room #' . (string) $order->roomId),
                'booking_lock_no' => $order->bookingLockNo,
                'reservation_no' => $order->reservationNo,
                'source_no' => $order->sourceNo,
                'source_channel' => $order->sourceChannel,
                'start_at' => $firstItem?->startAt?->format('Y-m-d H:i:s'),
                'end_at' => $firstItem?->endAt?->format('Y-m-d H:i:s'),
                'created_at' => $order->createdAt?->format('Y-m-d H:i:s'),
                'paid_at' => $order->paidAt?->format('Y-m-d H:i:s'),
                'completed_at' => $order->completedAt?->format('Y-m-d H:i:s'),
            ],
            'third_party_coupon' => is_array($meta['third_party_coupon'] ?? null) ? $meta['third_party_coupon'] : null,
            'items' => array_map(fn (OrderItem $item): array => $this->buildOrderItemRecord($item), $items),
            'state_timeline' => $stateTimeline,
            'status_timeline' => array_map(fn (array $log): array => [
                'key' => $log['log_no'],
                'status' => $log['to_state'],
                'status_text' => $this->mapStatusText((string) $log['to_state']),
                'title' => $log['action'],
                'occurred_at' => $log['occurred_at'],
                'payload' => $log['context'],
                'meta' => $log['meta'],
            ], $stateTimeline),
            'event_records' => array_map(fn (OrderEvent $event): array => $this->buildEventRecord($event), $events),
            'operation_logs' => array_map(fn (OrderOperationLog $log): array => $this->buildOperationLogRecord($log), $operationLogs),
            'billing_snapshot' => [
                'current' => $this->buildAmountInfo($order->amountSnapshot),
                'created' => is_string($createdBillingSnapshotId) && $this->billingSnapshotService !== null
                    ? $this->billingSnapshotService->find($createdBillingSnapshotId)
                    : null,
                'settlement' => is_string($settlementBillingSnapshotId) && $this->billingSnapshotService !== null
                    ? $this->billingSnapshotService->find($settlementBillingSnapshotId)
                    : null,
                'placeholder' => $createdBillingSnapshotId === null && $settlementBillingSnapshotId === null,
            ],
            'payment_info' => [
                'status' => $order->status === OrderStatus::PENDING_PAYMENT->value ? 'pending' : 'placeholder',
                'placeholder' => true,
            ],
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
            'created_at' => $order->createdAt?->format('Y-m-d H:i:s'),
            'completed_at' => $order->completedAt?->format('Y-m-d H:i:s'),
            'amounts' => $this->buildAmountInfo($order->amountSnapshot),
            'third_party_coupon' => is_array($order->meta['third_party_coupon'] ?? null) ? $order->meta['third_party_coupon'] : null,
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

    private function buildStateLogRecord(OrderStateLog $log): array
    {
        return [
            'log_no' => $log->logNo,
            'state_machine' => $log->stateMachine,
            'from_state' => $log->fromState,
            'to_state' => $log->toState,
            'action' => $log->action,
            'occurred_at' => $log->occurredAt->format('Y-m-d H:i:s'),
            'context' => $log->context,
            'meta' => $log->meta,
        ];
    }

    private function buildEventRecord(OrderEvent $event): array
    {
        return [
            'event_no' => $event->eventNo,
            'event_name' => $event->eventName,
            'occurred_at' => $event->occurredAt->format('Y-m-d H:i:s'),
            'payload' => $event->payload,
            'meta' => $event->meta,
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

    /**
     * @return array<string, mixed>
     */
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

    private function requireOrder(string $orderNo): OrderAggregate
    {
        $order = $this->orderRepository->findByOrderNo($orderNo);

        if ($order === null) {
            throw new \DomainException(sprintf('Order "%s" not found.', $orderNo));
        }

        return $order;
    }

    /**
     * @param array<string, mixed> $result
     */
    private function dispatchDomainEvent(array $result): void
    {
        if (isset($result['domain_event']) && is_object($result['domain_event'])) {
            event($result['domain_event']);
        }
    }

    private function mapStatusText(string $status): string
    {
        return match ($status) {
            OrderStatus::CREATED->value => 'created',
            OrderStatus::PENDING_PAYMENT->value => 'pending_payment',
            OrderStatus::PAID->value => 'paid',
            OrderStatus::WAIT_USE->value => 'wait_use',
            OrderStatus::IN_USE->value => 'in_use',
            OrderStatus::WAIT_FINAL_PAYMENT->value => 'wait_final_payment',
            OrderStatus::COMPLETING->value => 'completing',
            OrderStatus::COMPLETED->value => 'completed',
            OrderStatus::CANCELLED->value => 'cancelled',
            OrderStatus::REFUNDING->value => 'refunding',
            OrderStatus::REFUNDED->value => 'refunded',
            OrderStatus::EXCEPTION->value => 'exception',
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

    private function resolveDefaultBillingCalculator(): ?BillingCalculator
    {
        $container = Container::getInstance();

        if ($container instanceof Container && $container->bound(BillingCalculator::class)) {
            return $container->make(BillingCalculator::class);
        }

        return null;
    }

    private function resolveDefaultBillingSnapshotService(): ?BillingSnapshotService
    {
        $container = Container::getInstance();

        if ($container instanceof Container && $container->bound(BillingSnapshotService::class)) {
            return $container->make(BillingSnapshotService::class);
        }

        return new BillingSnapshotService();
    }

    private function resolveDefaultOrderAmountSnapshotPersistenceService(): ?OrderAmountSnapshotPersistenceService
    {
        $container = Container::getInstance();

        if ($container instanceof Container && $container->bound(OrderAmountSnapshotPersistenceService::class)) {
            return $container->make(OrderAmountSnapshotPersistenceService::class);
        }

        return new OrderAmountSnapshotPersistenceService();
    }

    private function resolveDefaultBookingLockService(): ?BookingLockService
    {
        $container = Container::getInstance();

        if ($container instanceof Container && $container->bound(BookingLockService::class)) {
            return $container->make(BookingLockService::class);
        }

        return new BookingLockService();
    }

    private function resolveDefaultOrderRoomStateCoordinator(): ?OrderRoomStateCoordinator
    {
        $container = Container::getInstance();

        if ($container instanceof Container && $container->bound(OrderRoomStateCoordinator::class)) {
            return $container->make(OrderRoomStateCoordinator::class);
        }

        return new OrderRoomStateCoordinator();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function prepareCreateOrderPayload(array $payload): array
    {
        if ($this->billingCalculator === null || ! $this->canUseBillingCalculator()) {
            return $payload;
        }

        if (! isset($payload['order_no']) || ! is_string($payload['order_no']) || $payload['order_no'] === '') {
            $payload['order_no'] = 'ORD-' . now()->format('YmdHis') . strtoupper(Str::random(6));
        }

        $priceSnapshot = $payload['price_snapshot'] ?? [];
        if (! is_array($priceSnapshot)) {
            $priceSnapshot = [];
        }

        if (isset($priceSnapshot['billing_snapshot_id'])) {
            return $payload;
        }

        $startAt = $payload['time_range']['start_at'] ?? $payload['start_at'] ?? null;
        $endAt = $payload['time_range']['end_at'] ?? $payload['end_at'] ?? null;
        if (! is_string($startAt) || ! is_string($endAt) || $startAt === '' || $endAt === '') {
            return $payload;
        }

        try {
            $calculated = $this->billingCalculator->previewForOrderCreate([
                'order_no' => $payload['order_no'],
                'store_id' => $payload['store_id'] ?? null,
                'room_id' => $payload['room_id'] ?? null,
                'business_type' => $payload['business_type'] ?? 'general',
                'start_at' => $startAt,
                'end_at' => $endAt,
                'selected_package_id' => $payload['selected_package_id'] ?? null,
                'free_duration_seconds' => $payload['free_duration_seconds'] ?? 0,
                'selected_discount_assets' => $payload['selected_discount_assets'] ?? [],
                'discount_breakdown' => $payload['discount_breakdown'] ?? [],
                'quote_token' => $payload['quote_token'] ?? null,
                'version_fingerprint' => $payload['version_fingerprint'] ?? null,
            ]);
        } catch (\RuntimeException $exception) {
            if ($exception->getMessage() === 'No applicable billing rule or package found.') {
                return $payload;
            }

            throw $exception;
        }

        $billingSnapshot = $calculated['committed_snapshot'];
        $orderAmountSnapshot = $calculated['order_amount_snapshot'];

        $payload['price_snapshot'] = $priceSnapshot + $orderAmountSnapshot + [
            'billing_snapshot_id' => $billingSnapshot['billing_snapshot_id'] ?? null,
            'billing_snapshot_db_id' => $billingSnapshot['billing_snapshot_db_id'] ?? null,
            'quote_token' => $billingSnapshot['quote_token'] ?? ($payload['quote_token'] ?? null),
            'version_fingerprint' => $billingSnapshot['version_fingerprint'] ?? ($payload['version_fingerprint'] ?? null),
            'price_breakdown' => $billingSnapshot['price_breakdown'] ?? [],
            'room_name' => $priceSnapshot['room_name'] ?? $priceSnapshot['roomName'] ?? ('Room #' . (string) ($payload['room_id'] ?? 0)),
            'store_name' => $priceSnapshot['store_name'] ?? $priceSnapshot['storeName'] ?? (isset($payload['store_id']) ? ('Store #' . (string) $payload['store_id']) : null),
        ];
        $payload['_billing_snapshot_id'] = $billingSnapshot['billing_snapshot_id'] ?? null;

        return $payload;
    }

    /**
     * @param array<string, mixed> $context
     * @return array{order: OrderAggregate, billing_snapshot: array<string, mixed>, order_amount_snapshot: array<string, mixed>}|null
     */
    private function captureSettlementForOrder(string $orderNo, OrderAggregate $completedOrder, array $context): ?array
    {
        if ($this->billingCalculator === null || ! $this->canUseBillingCalculator()) {
            return null;
        }

        $timeRange = is_array($completedOrder->meta['time_range'] ?? null)
            ? $completedOrder->meta['time_range']
            : [];
        $priceSnapshot = is_array($completedOrder->meta['price_snapshot'] ?? null)
            ? $completedOrder->meta['price_snapshot']
            : [];

        $startAt = $timeRange['start_at'] ?? $completedOrder->createdAt?->format('Y-m-d H:i:s');
        $endAt = $completedOrder->completedAt?->format('Y-m-d H:i:s') ?? ($timeRange['end_at'] ?? null);
        if (! is_string($startAt) || ! is_string($endAt) || $startAt === '' || $endAt === '') {
            return null;
        }

        $settlement = $this->billingCalculator->settlementForCompletedOrder(
            orderNo: $orderNo,
            payload: [
                'store_id' => $completedOrder->storeId,
                'room_id' => $completedOrder->roomId,
                'business_type' => $completedOrder->meta['business_type'] ?? 'general',
                'start_at' => $startAt,
                'end_at' => $endAt,
                'paid_amount' => $completedOrder->amountSnapshot?->paidAmount ?: ($completedOrder->amountSnapshot?->finalAmount ?? '0.00'),
                'quote_token' => $priceSnapshot['quote_token'] ?? null,
                'version_fingerprint' => $priceSnapshot['version_fingerprint'] ?? null,
                'selected_discount_assets' => $priceSnapshot['selected_discount_assets'] ?? [],
                'discount_breakdown' => $priceSnapshot['discount_breakdown'] ?? [],
            ],
        );

        $meta = $completedOrder->meta ?? [];
        $meta['settlement_billing_snapshot_id'] = $settlement['committed_snapshot']['billing_snapshot_id'] ?? null;
        $meta['settlement_price_snapshot'] = $settlement['order_amount_snapshot'] + [
            'billing_snapshot_id' => $settlement['committed_snapshot']['billing_snapshot_id'] ?? null,
            'billing_snapshot_db_id' => $settlement['committed_snapshot']['billing_snapshot_db_id'] ?? null,
        ];

        $orderAmountSnapshot = $settlement['order_amount_snapshot'];
        $updatedOrder = new OrderAggregate(
            id: $completedOrder->id,
            orderNo: $completedOrder->orderNo,
            orderType: $completedOrder->orderType,
            status: $completedOrder->status,
            memberId: $completedOrder->memberId,
            merchantId: $completedOrder->merchantId,
            storeId: $completedOrder->storeId,
            roomId: $completedOrder->roomId,
            amountSnapshot: new OrderAmountSnapshot(
                snapshotType: 'main_order',
                originalAmount: (string) ($orderAmountSnapshot['original_amount'] ?? $completedOrder->amountSnapshot?->originalAmount ?? '0.00'),
                payableAmount: (string) ($orderAmountSnapshot['payable_amount'] ?? $completedOrder->amountSnapshot?->payableAmount ?? '0.00'),
                paidAmount: (string) ($orderAmountSnapshot['paid_amount'] ?? $completedOrder->amountSnapshot?->paidAmount ?? '0.00'),
                finalAmount: (string) ($orderAmountSnapshot['final_amount'] ?? $completedOrder->amountSnapshot?->finalAmount ?? '0.00'),
                summaryAmount: (string) ($orderAmountSnapshot['summary_amount'] ?? $completedOrder->amountSnapshot?->summaryAmount ?? '0.00'),
                freeDurationDeductAmount: (string) ($orderAmountSnapshot['free_duration_deduct_amount'] ?? '0.00'),
                couponDeductAmount: (string) ($orderAmountSnapshot['coupon_deduct_amount'] ?? '0.00'),
                giftBalancePaidAmount: (string) ($orderAmountSnapshot['gift_balance_paid_amount'] ?? '0.00'),
                principalBalancePaidAmount: (string) ($orderAmountSnapshot['principal_balance_paid_amount'] ?? '0.00'),
                currency: (string) ($orderAmountSnapshot['currency'] ?? 'CNY'),
                breakdown: $orderAmountSnapshot['breakdown'] ?? [],
            ),
            items: $completedOrder->items,
            renewals: $completedOrder->renewals,
            createdAt: $completedOrder->createdAt,
            paidAt: $completedOrder->paidAt,
            completedAt: $completedOrder->completedAt,
            legacySourceTable: $completedOrder->legacySourceTable,
            legacySourceId: $completedOrder->legacySourceId,
            meta: $meta,
            bookingLockNo: $completedOrder->bookingLockNo,
            reservationNo: $completedOrder->reservationNo,
            sourceNo: $completedOrder->sourceNo,
            sourceChannel: $completedOrder->sourceChannel,
            idempotencyKey: $completedOrder->idempotencyKey,
        );

        return [
            'order' => $this->orderRepository->save($updatedOrder),
            'billing_snapshot' => $settlement['committed_snapshot'],
            'order_amount_snapshot' => $orderAmountSnapshot,
        ];
    }

    private function containerHas(string $abstract): bool
    {
        $container = Container::getInstance();

        return $container instanceof Container && $container->bound($abstract);
    }

    private function canUseBillingCalculator(): bool
    {
        if (! $this->containerHas('db')) {
            return false;
        }

        return Schema::hasTable('billing_rules')
            && Schema::hasTable('price_time_ranges')
            && Schema::hasTable('billing_snapshots')
            && Schema::hasTable('billing_details')
            && Schema::hasTable('order_amount_snapshots');
    }

    /**
     * @param array<string, mixed> $context
     * @return array{order: OrderAggregate, snapshot: array<string, mixed>}|null
     */
    private function syncPaidAmountSnapshot(OrderAggregate $order, array $context): ?array
    {
        if (! $this->containerHas('db') || ! Schema::hasTable('order_amount_snapshots')) {
            return null;
        }

        $snapshot = $this->buildPaidAmountSnapshotPayload($order, $context);
        $billingSnapshotId = $this->resolveCreatedBillingSnapshotId($order);

        $this->orderAmountSnapshotPersistenceService?->persist(
            orderNo: $order->orderNo,
            snapshot: $snapshot,
            snapshotType: 'main_order',
            sourceBillingSnapshotId: $billingSnapshotId,
            meta: ['stage' => 'payment_confirmed'],
        );

        $updatedOrder = new OrderAggregate(
            id: $order->id,
            orderNo: $order->orderNo,
            orderType: $order->orderType,
            status: $order->status,
            memberId: $order->memberId,
            merchantId: $order->merchantId,
            storeId: $order->storeId,
            roomId: $order->roomId,
            amountSnapshot: new OrderAmountSnapshot(
                snapshotType: 'main_order',
                originalAmount: (string) $snapshot['original_amount'],
                listPriceAmount: (string) ($snapshot['list_price_amount'] ?? $snapshot['original_amount']),
                discountAmount: (string) ($snapshot['discount_amount'] ?? '0.00'),
                couponAmount: (string) ($snapshot['coupon_amount'] ?? '0.00'),
                benefitWriteoffAmount: (string) ($snapshot['benefit_writeoff_amount'] ?? '0.00'),
                freeDurationDeductAmount: (string) ($snapshot['free_duration_deduct_amount'] ?? '0.00'),
                couponDeductAmount: (string) ($snapshot['coupon_deduct_amount'] ?? '0.00'),
                giftBalancePaidAmount: (string) ($snapshot['gift_balance_paid_amount'] ?? '0.00'),
                principalBalancePaidAmount: (string) ($snapshot['principal_balance_paid_amount'] ?? '0.00'),
                walletPrincipalAmount: (string) ($snapshot['wallet_principal_amount'] ?? '0.00'),
                walletGiftAmount: (string) ($snapshot['wallet_gift_amount'] ?? '0.00'),
                channelPaidAmount: (string) ($snapshot['channel_paid_amount'] ?? '0.00'),
                payableAmount: (string) ($snapshot['payable_amount'] ?? '0.00'),
                paidAmount: (string) ($snapshot['paid_amount'] ?? '0.00'),
                refundAmount: (string) ($snapshot['refund_amount'] ?? '0.00'),
                finalAmount: (string) ($snapshot['final_amount'] ?? '0.00'),
                summaryAmount: (string) ($snapshot['summary_amount'] ?? '0.00'),
                currency: (string) ($snapshot['currency'] ?? 'CNY'),
                breakdown: is_array($snapshot['breakdown'] ?? null) ? $snapshot['breakdown'] : [],
            ),
            items: $order->items,
            renewals: $order->renewals,
            createdAt: $order->createdAt,
            paidAt: $order->paidAt,
            completedAt: $order->completedAt,
            legacySourceTable: $order->legacySourceTable,
            legacySourceId: $order->legacySourceId,
            meta: $this->mergePaymentMeta($order->meta ?? [], $context, $snapshot),
            bookingLockNo: $order->bookingLockNo,
            reservationNo: $order->reservationNo,
            sourceNo: $order->sourceNo,
            sourceChannel: $order->sourceChannel,
            idempotencyKey: $order->idempotencyKey,
        );

        return [
            'order' => $this->orderRepository->save($updatedOrder),
            'snapshot' => $snapshot,
        ];
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function buildPaidAmountSnapshotPayload(OrderAggregate $order, array $context): array
    {
        $baseSnapshot = $order->amountSnapshot;
        $confirmedAmount = $this->normalizeMoney(
            $context['confirmed_amount']
                ?? $context['paid_amount']
                ?? $baseSnapshot?->finalAmount
                ?? '0.00'
        );
        $channelAmount = $this->normalizeMoney(
            $context['channel_paid_amount']
                ?? $confirmedAmount
        );

        return [
            'currency' => $baseSnapshot?->currency ?? 'CNY',
            'original_amount' => $baseSnapshot?->originalAmount ?? '0.00',
            'list_price_amount' => $baseSnapshot?->listPriceAmount ?: ($baseSnapshot?->originalAmount ?? '0.00'),
            'discount_amount' => $baseSnapshot?->discountAmount ?? '0.00',
            'coupon_amount' => $baseSnapshot?->couponAmount ?? '0.00',
            'benefit_writeoff_amount' => $baseSnapshot?->benefitWriteoffAmount ?? '0.00',
            'free_duration_deduct_amount' => $baseSnapshot?->freeDurationDeductAmount ?? '0.00',
            'coupon_deduct_amount' => $baseSnapshot?->couponDeductAmount ?? '0.00',
            'gift_balance_paid_amount' => $baseSnapshot?->giftBalancePaidAmount ?? '0.00',
            'principal_balance_paid_amount' => $baseSnapshot?->principalBalancePaidAmount ?? '0.00',
            'wallet_principal_amount' => $baseSnapshot?->walletPrincipalAmount ?? '0.00',
            'wallet_gift_amount' => $baseSnapshot?->walletGiftAmount ?? '0.00',
            'channel_paid_amount' => $channelAmount,
            'payable_amount' => $baseSnapshot?->payableAmount ?: ($baseSnapshot?->finalAmount ?? $confirmedAmount),
            'paid_amount' => $confirmedAmount,
            'refund_amount' => $baseSnapshot?->refundAmount ?? '0.00',
            'final_amount' => $baseSnapshot?->finalAmount ?? $confirmedAmount,
            'summary_amount' => $confirmedAmount,
            'breakdown' => $baseSnapshot?->breakdown ?? [],
            'billing_snapshot_db_id' => $this->resolveCreatedBillingSnapshotDbId($order),
        ];
    }

    private function resolveCreatedBillingSnapshotId(OrderAggregate $order): ?string
    {
        $meta = is_array($order->meta) ? $order->meta : [];
        $priceSnapshot = is_array($meta['price_snapshot'] ?? null) ? $meta['price_snapshot'] : [];

        return is_string($meta['billing_snapshot_id'] ?? null)
            ? $meta['billing_snapshot_id']
            : (is_string($priceSnapshot['billing_snapshot_id'] ?? null) ? $priceSnapshot['billing_snapshot_id'] : null);
    }

    private function resolveCreatedBillingSnapshotDbId(OrderAggregate $order): ?int
    {
        $meta = is_array($order->meta) ? $order->meta : [];
        $priceSnapshot = is_array($meta['price_snapshot'] ?? null) ? $meta['price_snapshot'] : [];
        $embedded = $priceSnapshot['billing_snapshot_db_id'] ?? null;

        return is_numeric($embedded) ? (int) $embedded : null;
    }

    /**
     * @param array<string, mixed> $meta
     * @param array<string, mixed> $context
     * @param array<string, mixed> $snapshot
     * @return array<string, mixed>
     */
    private function mergePaymentMeta(array $meta, array $context, array $snapshot): array
    {
        $meta['payment_method'] = (string) ($meta['payment_method'] ?? $context['payment_method'] ?? 'WECHAT_PAY');
        $meta['payment_status'] = 'paid';
        $meta['payment_channel'] = (string) ($context['payment_channel'] ?? $context['channel_code'] ?? $meta['payment_channel'] ?? 'wechat_pay');
        $meta['paid_amount'] = (string) ($snapshot['paid_amount'] ?? '0.00');

        if (isset($context['payment_transaction_no'])) {
            $meta['payment_transaction_no'] = (string) $context['payment_transaction_no'];
        }

        if (isset($context['payment_order_no'])) {
            $meta['payment_order_no'] = (string) $context['payment_order_no'];
        }

        if (isset($context['out_trade_no'])) {
            $meta['out_trade_no'] = (string) $context['out_trade_no'];
        }

        if (isset($context['channel_trade_no'])) {
            $meta['channel_trade_no'] = (string) $context['channel_trade_no'];
        }

        return $meta;
    }

    private function normalizeMoney(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function releaseBookingLockForOrder(OrderAggregate $order, array $context): array
    {
        if ($this->bookingLockService === null) {
            return [
                'status' => 'skipped',
                'reason' => 'booking_lock_service_unavailable',
            ];
        }

        if ($order->bookingLockNo === null && $order->reservationNo === null) {
            return [
                'status' => 'skipped',
                'reason' => 'booking_lock_not_linked',
            ];
        }

        return $this->bookingLockService->release([
            'lock_no' => $order->bookingLockNo,
            'reservation_no' => $order->reservationNo,
            'release_reason' => 'order_cancel',
            'released_at' => $context['occurred_at'] ?? now()->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function releaseRoomHoldForCancelledOrder(OrderAggregate $order, array $context): array
    {
        if ($this->orderRoomStateCoordinator === null || $order->roomId === null) {
            return [
                'status' => 'skipped',
                'reason' => 'room_state_unavailable',
            ];
        }

        $this->orderRoomStateCoordinator->releaseReservationHold(
            roomId: $order->roomId,
            context: [
                'order_no' => $order->orderNo,
                'reason' => 'order_cancel',
                'source' => 'order_module',
                'requested_reason' => $context['reason'] ?? null,
            ],
        );

        return [
            'status' => 'released',
            'room_id' => $order->roomId,
        ];
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function promoteBookingLockForOrder(OrderAggregate $order, array $context): array
    {
        if ($this->bookingLockService === null) {
            return [
                'status' => 'skipped',
                'reason' => 'booking_lock_service_unavailable',
            ];
        }

        if ($order->bookingLockNo === null && $order->reservationNo === null) {
            return [
                'status' => 'skipped',
                'reason' => 'booking_lock_not_linked',
            ];
        }

        return $this->bookingLockService->promote([
            'lock_no' => $order->bookingLockNo,
            'reservation_no' => $order->reservationNo,
            'order_no' => $order->orderNo,
            'source' => 'order_module',
            'promoted_at' => $context['occurred_at'] ?? now()->format('Y-m-d H:i:s'),
        ]);
    }

    public function overview(): array
    {
        return [
            'module' => 'Order',
            'status' => 'ready',
            'message' => 'Order module facade is ready for query, cancel, and complete actions.',
        ];
    }
}
