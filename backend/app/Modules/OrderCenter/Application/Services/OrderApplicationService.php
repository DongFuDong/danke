<?php

declare(strict_types=1);

namespace App\Modules\OrderCenter\Application\Services;

use App\Modules\Booking\Domain\Contracts\BookingLockRepository;
use App\Modules\Booking\Domain\Entities\BookingLock;
use App\Modules\Booking\Domain\Enums\BookingLockStatus;
use App\Modules\Booking\Infrastructure\Repositories\DbBookingLockRepository;
use App\Modules\Booking\Infrastructure\Repositories\InMemoryBookingLockRepository;
use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Events\OrderCompleted;
use App\Modules\Order\Domain\Events\OrderCreated;
use App\Modules\Order\Domain\Events\OrderFinishConfirmed;
use App\Modules\Order\Domain\Events\OrderPaid;
use App\Modules\Order\Domain\Events\OrderRefunded;
use App\Modules\Order\Domain\Events\OrderStarted;
use App\Modules\OrderCenter\Domain\Contracts\OrderRepository;
use App\Modules\OrderCenter\Domain\Entities\OrderAggregate;
use App\Modules\OrderCenter\Domain\Entities\OrderAmountSnapshot;
use App\Modules\OrderCenter\Domain\Entities\OrderEvent;
use App\Modules\OrderCenter\Domain\Entities\OrderItem;
use App\Modules\OrderCenter\Domain\Entities\OrderStateLog;
use App\Modules\OrderCenter\Domain\Contracts\OrderItemRepository;
use App\Modules\OrderCenter\Domain\StateMachines\OrderStateMachine;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderItemRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderItemRepository;
use App\Shared\Support\StateMachine\DTO\StateTransitionLogDto;
use DateTimeImmutable;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderApplicationService
{
    public function __construct(
        private ?OrderRepository $orderRepository = null,
        private ?OrderItemRepository $orderItemRepository = null,
        private ?BookingLockRepository $bookingLockRepository = null,
        private ?OrderStateMachine $orderStateMachine = null,
        private ?OrderEventRecorder $orderEventRecorder = null,
        private ?OrderStateLogRecorder $orderStateLogRecorder = null,
        private ?OrderOperationLogRecorder $orderOperationLogRecorder = null,
    ) {
        $this->orderRepository ??= $this->resolveDefaultOrderRepository();
        $this->orderItemRepository ??= $this->resolveDefaultOrderItemRepository();
        $this->bookingLockRepository ??= $this->resolveDefaultBookingLockRepository();
        $this->orderStateMachine ??= new OrderStateMachine();
        $this->orderEventRecorder ??= new OrderEventRecorder();
        $this->orderStateLogRecorder ??= new OrderStateLogRecorder();
        $this->orderOperationLogRecorder ??= new OrderOperationLogRecorder();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createOrder(array $payload = []): array
    {
        $orderNo = (string) ($payload['order_no'] ?? 'ORDER-PLACEHOLDER');

        $order = new OrderAggregate(
            id: null,
            orderNo: $orderNo,
            orderType: (string) ($payload['order_type'] ?? 'room_service'),
            status: OrderStatus::CREATED->value,
            memberId: isset($payload['member_id']) ? (int) $payload['member_id'] : null,
            merchantId: isset($payload['merchant_id']) ? (int) $payload['merchant_id'] : null,
            storeId: isset($payload['store_id']) ? (int) $payload['store_id'] : null,
            roomId: isset($payload['room_id']) ? (int) $payload['room_id'] : null,
            amountSnapshot: new OrderAmountSnapshot(
                originalAmount: $this->normalizeMoney($payload['original_amount'] ?? 0),
                finalAmount: $this->normalizeMoney($payload['final_amount'] ?? $payload['original_amount'] ?? 0),
            ),
            createdAt: new DateTimeImmutable(),
            legacySourceTable: isset($payload['legacy_source_table']) ? (string) $payload['legacy_source_table'] : null,
            legacySourceId: isset($payload['legacy_source_id']) ? (int) $payload['legacy_source_id'] : null,
            meta: [
                'skeleton' => true,
                'write_service' => self::class,
            ],
        );

        return $this->performTransition(
            order: $order,
            toStatus: OrderStatus::PENDING_PAYMENT,
            action: 'create_order',
            eventName: 'order.created',
            context: ['payload' => $payload],
            domainEventFactory: fn (OrderAggregate $saved): OrderCreated => new OrderCreated(
                orderNo: $saved->orderNo,
                orderId: $saved->id,
                storeId: $saved->storeId,
                roomId: $saved->roomId,
                context: ['payload' => $payload]
            )
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createBookingOrder(array $payload): array
    {
        $normalized = $this->normalizeBookingPayload($payload);
        $lock = $this->resolveBookingLock($normalized);

        $existingByLock = $this->orderRepository->findByBookingLockNo($lock->lockNo);
        if ($existingByLock !== null) {
            return $this->buildBookingReplayResponse($existingByLock, $lock, 'duplicate_lock_submission');
        }

        if ($normalized['idempotency_key'] !== null) {
            $existingByIdempotency = $this->orderRepository->findByIdempotencyKey($normalized['idempotency_key']);
            if ($existingByIdempotency !== null) {
                return $this->buildBookingReplayResponse($existingByIdempotency, $lock, 'duplicate_idempotency_key');
            }
        }

        return DB::transaction(function () use ($normalized, $lock): array {
            $order = $this->buildBookingOrderAggregate($normalized, $lock);
            $created = $this->performTransition(
                order: $order,
                toStatus: OrderStatus::PENDING_PAYMENT,
                action: 'create_booking_order',
                eventName: 'order.created',
                context: [
                    'booking_lock_no' => $lock->lockNo,
                    'lock_token' => $normalized['lock_token'],
                    'time_range' => $normalized['time_range'],
                    'price_snapshot' => $normalized['price_snapshot'],
                    'request' => $normalized['raw_payload'],
                ],
                domainEventFactory: fn (OrderAggregate $saved): OrderCreated => new OrderCreated(
                    orderNo: $saved->orderNo,
                    orderId: $saved->id,
                    storeId: $saved->storeId,
                    roomId: $saved->roomId,
                    context: [
                        'booking_lock_no' => $lock->lockNo,
                        'reservation_no' => $saved->reservationNo,
                        'source_channel' => $saved->sourceChannel,
                    ]
                )
            );

            $savedOrder = $created['order'];
            $savedItems = $this->orderItemRepository->saveMany([
                $this->buildBookingOrderItem($savedOrder, $normalized, $lock),
            ]);

            $savedOrder = new OrderAggregate(
                id: $savedOrder->id,
                orderNo: $savedOrder->orderNo,
                orderType: $savedOrder->orderType,
                status: $savedOrder->status,
                memberId: $savedOrder->memberId,
                merchantId: $savedOrder->merchantId,
                storeId: $savedOrder->storeId,
                roomId: $savedOrder->roomId,
                amountSnapshot: $savedOrder->amountSnapshot,
                items: $savedItems,
                renewals: $savedOrder->renewals,
                createdAt: $savedOrder->createdAt,
                paidAt: $savedOrder->paidAt,
                completedAt: $savedOrder->completedAt,
                legacySourceTable: $savedOrder->legacySourceTable,
                legacySourceId: $savedOrder->legacySourceId,
                meta: $savedOrder->meta,
                bookingLockNo: $savedOrder->bookingLockNo,
                reservationNo: $savedOrder->reservationNo,
                sourceNo: $savedOrder->sourceNo,
                sourceChannel: $savedOrder->sourceChannel,
                idempotencyKey: $savedOrder->idempotencyKey,
            );

            $operationLog = $this->orderOperationLogRecorder->record(
                orderNo: $savedOrder->orderNo,
                operationType: 'create_booking_order',
                operatorType: 'user',
                operatorId: $savedOrder->memberId,
                payload: [
                    'booking_lock_no' => $lock->lockNo,
                    'time_range' => $normalized['time_range'],
                    'price_snapshot' => $normalized['price_snapshot'],
                ],
                meta: [
                    'source_channel' => $savedOrder->sourceChannel,
                    'request' => $normalized['raw_payload'],
                ],
            );

            $promotedLock = $this->bookingLockRepository->save(new BookingLock(
                id: $lock->id,
                lockNo: $lock->lockNo,
                lockKey: $lock->lockKey,
                reservationNo: $savedOrder->reservationNo ?? $lock->reservationNo,
                sourceNo: $savedOrder->sourceNo ?? $lock->sourceNo,
                promotedOrderNo: $savedOrder->orderNo,
                storeId: $lock->storeId,
                roomId: $lock->roomId,
                status: $lock->status,
                lockType: $lock->lockType,
                activeToken: $lock->activeToken,
                idempotencyKey: $lock->idempotencyKey,
                blockStartAt: $lock->blockStartAt,
                blockEndAt: $lock->blockEndAt,
                holdExpiresAt: $lock->holdExpiresAt,
                confirmedAt: $lock->confirmedAt,
                releasedAt: $lock->releasedAt,
                cleaningBufferMinutes: $lock->cleaningBufferMinutes,
                source: $lock->source,
                meta: array_merge($lock->meta ?? [], [
                    'order_no' => $savedOrder->orderNo,
                    'order_created_at' => $savedOrder->createdAt?->format(DATE_ATOM),
                ]),
            ));

            $created['order'] = $savedOrder;
            $created['order_item_count'] = count($savedItems);
            $created['order_items'] = $savedItems;
            $created['order_operation_log'] = $operationLog;
            $created['booking_lock'] = $promotedLock;
            $created['status'] = 'created';
            $created['message'] = 'Booking order created from an active booking lock and persisted with order items, event, and state log.';

            return $created;
        });
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function markPaid(string $orderNo, array $context = []): array
    {
        return $this->transitionExistingOrder(
            orderNo: $orderNo,
            toStatus: OrderStatus::PAID,
            action: 'mark_paid',
            eventName: 'order.paid',
            context: $context,
            domainEventFactory: fn (OrderAggregate $saved): OrderPaid => new OrderPaid(
                orderNo: $saved->orderNo,
                orderId: $saved->id,
                storeId: $saved->storeId,
                roomId: $saved->roomId,
                context: $context
            )
        );
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function startOrder(string $orderNo, array $context = []): array
    {
        return $this->transitionExistingOrder(
            orderNo: $orderNo,
            toStatus: OrderStatus::IN_USE,
            action: 'start_order',
            eventName: 'order.started',
            context: $context,
            domainEventFactory: fn (OrderAggregate $saved): OrderStarted => new OrderStarted(
                orderNo: $saved->orderNo,
                orderId: $saved->id,
                storeId: $saved->storeId,
                roomId: $saved->roomId,
                context: $context
            )
        );
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function moveToWaitUse(string $orderNo, array $context = []): array
    {
        return $this->transitionExistingOrder(
            orderNo: $orderNo,
            toStatus: OrderStatus::WAIT_USE,
            action: 'move_to_wait_use',
            eventName: 'order.wait_use',
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function rollbackStartFailure(string $orderNo, array $context = []): array
    {
        return $this->transitionExistingOrder(
            orderNo: $orderNo,
            toStatus: OrderStatus::WAIT_USE,
            action: 'rollback_start_failure',
            eventName: 'order.start_rolled_back',
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function confirmFinish(string $orderNo, array $context = []): array
    {
        return $this->transitionExistingOrder(
            orderNo: $orderNo,
            toStatus: OrderStatus::WAIT_FINAL_PAYMENT,
            action: 'confirm_finish',
            eventName: 'order.finish_confirmed',
            context: $context,
            domainEventFactory: fn (OrderAggregate $saved): OrderFinishConfirmed => new OrderFinishConfirmed(
                orderNo: $saved->orderNo,
                orderId: $saved->id,
                storeId: $saved->storeId,
                roomId: $saved->roomId,
                context: $context
            )
        );
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function completeOrder(string $orderNo, array $context = []): array
    {
        return $this->transitionExistingOrder(
            orderNo: $orderNo,
            toStatus: OrderStatus::COMPLETED,
            action: 'complete_order',
            eventName: 'order.completed',
            context: $context,
            domainEventFactory: fn (OrderAggregate $saved): OrderCompleted => new OrderCompleted(
                orderNo: $saved->orderNo,
                orderId: $saved->id,
                storeId: $saved->storeId,
                roomId: $saved->roomId,
                context: $context
            )
        );
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function requestRefund(string $orderNo, array $context = []): array
    {
        return $this->transitionExistingOrder(
            orderNo: $orderNo,
            toStatus: OrderStatus::REFUNDING,
            action: 'request_refund',
            eventName: 'order.refund_requested',
            context: $context,
        );
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function refundOrder(string $orderNo, array $context = []): array
    {
        return $this->transitionExistingOrder(
            orderNo: $orderNo,
            toStatus: OrderStatus::REFUNDED,
            action: 'refund_order',
            eventName: 'order.refunded',
            context: $context,
            domainEventFactory: fn (OrderAggregate $saved): OrderRefunded => new OrderRefunded(
                orderNo: $saved->orderNo,
                orderId: $saved->id,
                storeId: $saved->storeId,
                roomId: $saved->roomId,
                context: $context
            )
        );
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function cancelOrder(string $orderNo, array $context = []): array
    {
        return $this->transitionExistingOrder(
            orderNo: $orderNo,
            toStatus: OrderStatus::CANCELLED,
            action: 'cancel_order',
            eventName: 'order.cancelled',
            context: $context,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        return [
            'module' => 'OrderCenter',
            'surface' => 'write',
            'status' => 'placeholder',
            'state_machine' => OrderStateMachine::class,
            'repository' => $this->orderRepository::class,
            'event_recorder' => $this->orderEventRecorder::class,
            'state_log_recorder' => $this->orderStateLogRecorder::class,
            'message' => 'OrderCenter write skeleton is ready.',
        ];
    }

    /**
     * @param array<string, mixed> $context
     * @param null|callable(OrderAggregate): object $domainEventFactory
     * @return array<string, mixed>
     */
    private function transitionExistingOrder(
        string $orderNo,
        OrderStatus $toStatus,
        string $action,
        string $eventName,
        array $context = [],
        ?callable $domainEventFactory = null,
    ): array {
        $order = $this->orderRepository->findByOrderNo($orderNo);

        if ($order === null) {
            throw new \DomainException(sprintf(
                'Order "%s" was not found for action "%s".',
                $orderNo,
                $action
            ));
        }

        return $this->performTransition(
            order: $order,
            toStatus: $toStatus,
            action: $action,
            eventName: $eventName,
            context: $context,
            domainEventFactory: $domainEventFactory,
        );
    }

    /**
     * @param array<string, mixed> $context
     * @param null|callable(OrderAggregate): object $domainEventFactory
     * @return array<string, mixed>
     */
    private function performTransition(
        OrderAggregate $order,
        OrderStatus $toStatus,
        string $action,
        string $eventName,
        array $context = [],
        ?callable $domainEventFactory = null,
    ): array {
        $transition = $this->orderStateMachine->transition(
            $order->status,
            $toStatus->value,
            $action,
            $context
        );

        $updatedOrder = $this->applyTransitionState(
            order: $order,
            toStatus: $toStatus,
            context: $context,
        );
        $savedOrder = $this->orderRepository->save($updatedOrder);

        $stateLog = $this->orderStateLogRecorder->record(
            $savedOrder->orderNo,
            $transition,
            [
                'order_id' => $savedOrder->id,
                'target_status' => $toStatus->value,
            ]
        );
        $event = $this->orderEventRecorder->record(
            $savedOrder->orderNo,
            $eventName,
            [
                'status' => $savedOrder->status,
                'action' => $action,
            ],
            [
                'transition' => $transition->toArray(),
            ]
        );

        return [
            'module' => 'OrderCenter',
            'surface' => 'write',
            'action' => $action,
            'status' => 'ready',
            'state_transition' => $transition->toArray(),
            'order' => $savedOrder,
            'state_log' => $stateLog,
            'order_state_log' => $stateLog,
            'event' => $event,
            'order_event' => $event,
            'domain_event' => $domainEventFactory !== null ? $domainEventFactory($savedOrder) : null,
            'message' => sprintf(
                'OrderApplicationService completed action "%s" through OrderStateMachine without exposing direct status updates.',
                $action
            ),
        ];
    }

    /**
     * @param array<string, mixed> $context
     */
    private function applyTransitionState(
        OrderAggregate $order,
        OrderStatus $toStatus,
        array $context = [],
    ): OrderAggregate {
        $now = isset($context['occurred_at']) && is_string($context['occurred_at'])
            ? new DateTimeImmutable($context['occurred_at'])
            : new DateTimeImmutable();
        $meta = $order->meta ?? [];
        $meta['last_transition_context'] = $context;

        return new OrderAggregate(
            id: $order->id,
            orderNo: $order->orderNo,
            orderType: $order->orderType,
            status: $toStatus->value,
            memberId: $order->memberId,
            merchantId: $order->merchantId,
            storeId: $order->storeId,
            roomId: $order->roomId,
            amountSnapshot: $order->amountSnapshot,
            items: $order->items,
            renewals: $order->renewals,
            createdAt: $order->createdAt ?? $now,
            paidAt: in_array($toStatus, [OrderStatus::PAID, OrderStatus::WAIT_USE, OrderStatus::IN_USE, OrderStatus::WAIT_FINAL_PAYMENT, OrderStatus::COMPLETED, OrderStatus::REFUNDING, OrderStatus::REFUNDED], true)
                ? ($order->paidAt ?? $now)
                : $order->paidAt,
            completedAt: in_array($toStatus, [OrderStatus::COMPLETED, OrderStatus::REFUNDED], true)
                ? ($order->completedAt ?? $now)
                : $order->completedAt,
            legacySourceTable: $order->legacySourceTable,
            legacySourceId: $order->legacySourceId,
            meta: $meta,
            bookingLockNo: $order->bookingLockNo,
            reservationNo: $order->reservationNo,
            sourceNo: $order->sourceNo,
            sourceChannel: $order->sourceChannel,
            idempotencyKey: $order->idempotencyKey,
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{
     *   room_id:int,
     *   store_id:?int,
     *   member_id:?int,
     *   merchant_id:?int,
     *   order_no:string,
     *   reservation_no:?string,
     *   source_no:?string,
     *   source_channel:string,
     *   idempotency_key:?string,
     *   lock_token:string,
     *   lock_no:?string,
     *   time_range:array{start_at:string,end_at:string},
     *   price_snapshot:array<string,mixed>,
     *   raw_payload:array<string,mixed>
     * }
     */
    private function normalizeBookingPayload(array $payload): array
    {
        $timeRange = $payload['time_range'] ?? null;
        $startAt = is_array($timeRange) ? ($timeRange['start_at'] ?? null) : ($payload['start_at'] ?? null);
        $endAt = is_array($timeRange) ? ($timeRange['end_at'] ?? null) : ($payload['end_at'] ?? null);

        if (! is_numeric($payload['room_id'] ?? null) || (int) $payload['room_id'] <= 0) {
            throw new \InvalidArgumentException('room_id is required.');
        }

        if (! is_string($startAt) || $startAt === '' || ! is_string($endAt) || $endAt === '') {
            throw new \InvalidArgumentException('time_range.start_at and time_range.end_at are required.');
        }

        $lockToken = (string) ($payload['lock_token'] ?? '');
        if ($lockToken === '') {
            throw new \InvalidArgumentException('lock_token is required.');
        }

        $priceSnapshot = $payload['price_snapshot'] ?? [];
        if (! is_array($priceSnapshot)) {
            $priceSnapshot = ['raw' => $priceSnapshot];
        }

        $orderNo = isset($payload['order_no']) && is_string($payload['order_no']) && $payload['order_no'] !== ''
            ? $payload['order_no']
            : 'ORD-' . now()->format('YmdHis') . strtoupper(Str::random(6));

        return [
            'room_id' => (int) $payload['room_id'],
            'store_id' => isset($payload['store_id']) ? (int) $payload['store_id'] : null,
            'member_id' => isset($payload['member_id']) ? (int) $payload['member_id'] : null,
            'merchant_id' => isset($payload['merchant_id']) ? (int) $payload['merchant_id'] : null,
            'order_no' => $orderNo,
            'reservation_no' => isset($payload['reservation_no']) && $payload['reservation_no'] !== '' ? (string) $payload['reservation_no'] : null,
            'source_no' => isset($payload['source_no']) && $payload['source_no'] !== '' ? (string) $payload['source_no'] : null,
            'source_channel' => (string) ($payload['source_channel'] ?? $payload['channel'] ?? 'user_app'),
            'idempotency_key' => isset($payload['idempotency_key']) && $payload['idempotency_key'] !== '' ? (string) $payload['idempotency_key'] : null,
            'lock_token' => $lockToken,
            'lock_no' => isset($payload['lock_no']) && $payload['lock_no'] !== '' ? (string) $payload['lock_no'] : null,
            'time_range' => [
                'start_at' => (new DateTimeImmutable($startAt))->format('Y-m-d H:i:s'),
                'end_at' => (new DateTimeImmutable($endAt))->format('Y-m-d H:i:s'),
            ],
            'price_snapshot' => $priceSnapshot,
            'raw_payload' => $payload,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveBookingLock(array $payload): BookingLock
    {
        $lock = null;

        if ($payload['lock_no'] !== null) {
            $lock = $this->bookingLockRepository->findByLockNo($payload['lock_no']);
        }

        if ($lock === null) {
            $candidates = $this->bookingLockRepository->queryActiveLocks([
                'room_id' => $payload['room_id'],
                'start_before' => $payload['time_range']['end_at'],
                'end_after' => $payload['time_range']['start_at'],
            ]);

            foreach ($candidates as $candidate) {
                if ($candidate->activeToken === $payload['lock_token']) {
                    $lock = $candidate;
                    break;
                }
            }
        }

        if ($lock === null) {
            throw new \DomainException('No valid booking lock matched the provided lock token and time range.');
        }

        if ($lock->status === BookingLockStatus::EXPIRED) {
            throw new \DomainException(sprintf('Booking lock "%s" has expired.', $lock->lockNo));
        }

        if ($lock->status !== BookingLockStatus::HELD) {
            throw new \DomainException(sprintf('Booking lock "%s" is not an active hold.', $lock->lockNo));
        }

        if ($lock->activeToken !== $payload['lock_token']) {
            throw new \DomainException(sprintf('Booking lock "%s" token mismatch.', $lock->lockNo));
        }

        if ($lock->roomId !== $payload['room_id']) {
            throw new \DomainException(sprintf('Booking lock "%s" does not belong to room_id %d.', $lock->lockNo, $payload['room_id']));
        }

        $requestedStart = new DateTimeImmutable($payload['time_range']['start_at']);
        $requestedEnd = new DateTimeImmutable($payload['time_range']['end_at']);
        if ($lock->blockStartAt->format('Y-m-d H:i:s') !== $requestedStart->format('Y-m-d H:i:s')
            || $lock->blockEndAt->format('Y-m-d H:i:s') !== $requestedEnd->format('Y-m-d H:i:s')) {
            throw new \DomainException(sprintf('Booking lock "%s" time range mismatch.', $lock->lockNo));
        }

        $referenceNow = new DateTimeImmutable();
        if ($lock->holdExpiresAt !== null && $lock->holdExpiresAt <= $referenceNow) {
            $this->bookingLockRepository->expireDueLocks($referenceNow);
            throw new \DomainException(sprintf('Booking lock "%s" has expired.', $lock->lockNo));
        }

        return $lock;
    }

    /**
     * @param array<string, mixed> $normalized
     */
    private function buildBookingOrderAggregate(array $normalized, BookingLock $lock): OrderAggregate
    {
        $priceSnapshot = $normalized['price_snapshot'];
        $originalAmount = $this->normalizeMoney(
            $priceSnapshot['original_amount']
                ?? $priceSnapshot['originalAmount']
                ?? $priceSnapshot['list_price_amount']
                ?? $priceSnapshot['listPriceAmount']
                ?? $priceSnapshot['payable_amount']
                ?? $priceSnapshot['payableAmount']
                ?? 0
        );
        $finalAmount = $this->normalizeMoney(
            $priceSnapshot['final_amount']
                ?? $priceSnapshot['finalAmount']
                ?? $priceSnapshot['payable_amount']
                ?? $priceSnapshot['payableAmount']
                ?? $priceSnapshot['paid_amount']
                ?? $priceSnapshot['paidAmount']
                ?? $originalAmount
        );

        $meta = [
            'write_service' => self::class,
            'order_scene' => 'booking_create',
            'room_name' => $priceSnapshot['room_name'] ?? $priceSnapshot['roomName'] ?? ('Room #' . $normalized['room_id']),
            'store_name' => $priceSnapshot['store_name'] ?? $priceSnapshot['storeName'] ?? ($lock->storeId !== null ? ('Store #' . $lock->storeId) : null),
            'time_range' => $normalized['time_range'],
            'price_snapshot' => $priceSnapshot,
            'lock_source' => $lock->source,
        ];

        return new OrderAggregate(
            id: null,
            orderNo: $normalized['order_no'],
            orderType: 'booking_room',
            status: OrderStatus::CREATED->value,
            memberId: $normalized['member_id'],
            merchantId: $normalized['merchant_id'],
            storeId: $normalized['store_id'] ?? $lock->storeId,
            roomId: $normalized['room_id'],
            amountSnapshot: new OrderAmountSnapshot(
                originalAmount: $originalAmount,
                finalAmount: $finalAmount,
                payableAmount: $finalAmount,
                paidAmount: '0.00',
                summaryAmount: $finalAmount,
                breakdown: $priceSnapshot,
            ),
            items: [],
            renewals: [],
            createdAt: new DateTimeImmutable(),
            legacySourceTable: 'booking_locks',
            legacySourceId: $lock->id,
            meta: $meta,
            bookingLockNo: $lock->lockNo,
            reservationNo: $normalized['reservation_no'] ?? $lock->reservationNo,
            sourceNo: $normalized['source_no'] ?? $lock->sourceNo ?? $lock->lockNo,
            sourceChannel: $normalized['source_channel'],
            idempotencyKey: $normalized['idempotency_key'],
        );
    }

    /**
     * @param array<string, mixed> $normalized
     */
    private function buildBookingOrderItem(
        OrderAggregate $order,
        array $normalized,
        BookingLock $lock,
    ): OrderItem {
        $priceSnapshot = $normalized['price_snapshot'];
        $resourceName = (string) ($priceSnapshot['room_name'] ?? $priceSnapshot['roomName'] ?? $order->meta['room_name'] ?? ('Room #' . $order->roomId));
        $lineAmount = $this->normalizeMoney(
            $priceSnapshot['final_amount']
                ?? $priceSnapshot['finalAmount']
                ?? $priceSnapshot['payable_amount']
                ?? $priceSnapshot['payableAmount']
                ?? $order->amountSnapshot?->finalAmount
                ?? 0
        );
        $unitPrice = $this->normalizeMoney(
            $priceSnapshot['unit_price']
                ?? $priceSnapshot['unitPrice']
                ?? $priceSnapshot['original_amount']
                ?? $priceSnapshot['originalAmount']
                ?? $lineAmount
        );

        return new OrderItem(
            id: null,
            orderNo: $order->orderNo,
            itemType: 'booking_room_slot',
            resourceId: $order->roomId,
            resourceName: $resourceName,
            quantity: 1,
            unitPrice: (float) $unitPrice,
            lineAmount: (float) $lineAmount,
            meta: [
                'booking_lock_no' => $lock->lockNo,
                'reservation_no' => $order->reservationNo,
                'source_no' => $order->sourceNo,
            ],
            roomId: $order->roomId,
            startAt: new DateTimeImmutable($normalized['time_range']['start_at']),
            endAt: new DateTimeImmutable($normalized['time_range']['end_at']),
            sourceChannel: $order->sourceChannel,
            priceSnapshot: $priceSnapshot,
        );
    }

    private function buildBookingReplayResponse(
        OrderAggregate $order,
        BookingLock $lock,
        string $reason,
    ): array {
        $items = $this->orderItemRepository->listByOrderNo($order->orderNo);

        return [
            'module' => 'OrderCenter',
            'surface' => 'write',
            'action' => 'create_booking_order',
            'status' => 'replayed',
            'replayed' => true,
            'replay_reason' => $reason,
            'order' => new OrderAggregate(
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
            ),
            'booking_lock' => $lock,
            'order_items' => $items,
            'message' => 'Booking order creation replayed the already persisted order for this lock.',
        ];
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

    private function resolveDefaultBookingLockRepository(): BookingLockRepository
    {
        if ($this->containerHas('db')) {
            return new DbBookingLockRepository();
        }

        return new InMemoryBookingLockRepository();
    }

    private function containerHas(string $abstract): bool
    {
        $container = Container::getInstance();

        return $container instanceof Container && $container->bound($abstract);
    }

    private function normalizeMoney(mixed $value): string
    {
        if (is_string($value) && $value !== '') {
            $numeric = (float) $value;
            return number_format($numeric, 2, '.', '');
        }

        if (is_int($value) || is_float($value)) {
            return number_format((float) $value, 2, '.', '');
        }

        return '0.00';
    }
}
