<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Order\Application\Services;

use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Events\OrderCompleted;
use App\Modules\Order\Domain\Events\OrderCreated;
use App\Modules\Order\Domain\Events\OrderPaid;
use App\Modules\Order\Domain\Exceptions\OrderStateTransitionException;
use App\Modules\OrderCenter\Application\Services\OrderApplicationService;
use App\Modules\OrderCenter\Application\Services\OrderEventRecorder;
use App\Modules\OrderCenter\Application\Services\OrderStateLogRecorder;
use App\Modules\OrderCenter\Domain\StateMachines\OrderStateMachine;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderEventRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderStateLogRepository;
use PHPUnit\Framework\TestCase;

class OrderApplicationServiceTest extends TestCase
{
    public function test_create_order_records_state_log_and_event(): void
    {
        [$service, $eventRepository, $stateLogRepository] = $this->makeService();

        $result = $service->createOrder([
            'order_no' => 'ORD-STATE-001',
            'store_id' => 101,
            'room_id' => 301,
            'original_amount' => '88.00',
        ]);

        $this->assertSame(OrderStatus::PENDING_PAYMENT->value, $result['order']->status);
        $this->assertInstanceOf(OrderCreated::class, $result['domain_event']);

        $logs = $stateLogRepository->listByOrderNo('ORD-STATE-001');
        $events = $eventRepository->listByOrderNo('ORD-STATE-001');

        $this->assertCount(1, $logs);
        $this->assertSame(OrderStatus::CREATED->value, $logs[0]->fromState);
        $this->assertSame(OrderStatus::PENDING_PAYMENT->value, $logs[0]->toState);
        $this->assertSame('create_order', $logs[0]->action);

        $this->assertCount(1, $events);
        $this->assertSame('order.created', $events[0]->eventName);
    }

    public function test_paid_start_finish_complete_flow_is_recorded_append_only(): void
    {
        [$service, $eventRepository, $stateLogRepository] = $this->makeService();

        $service->createOrder(['order_no' => 'ORD-STATE-002']);
        $paid = $service->markPaid('ORD-STATE-002', ['payment_order_no' => 'PAY-1']);
        $service->startOrder('ORD-STATE-002', ['device_command_no' => 'CMD-1']);
        $service->confirmFinish('ORD-STATE-002', ['finish_reason' => 'room_closed']);
        $completed = $service->completeOrder('ORD-STATE-002', ['settlement_mode' => 'auto']);

        $this->assertInstanceOf(OrderPaid::class, $paid['domain_event']);
        $this->assertInstanceOf(OrderCompleted::class, $completed['domain_event']);
        $this->assertSame(OrderStatus::COMPLETED->value, $completed['order']->status);
        $this->assertNotNull($completed['order']->paidAt);
        $this->assertNotNull($completed['order']->completedAt);

        $logs = $stateLogRepository->listByOrderNo('ORD-STATE-002');
        $events = $eventRepository->listByOrderNo('ORD-STATE-002');

        $this->assertCount(5, $logs);
        $this->assertCount(5, $events);
        $this->assertSame([
            'order.created',
            'order.paid',
            'order.started',
            'order.finish_confirmed',
            'order.completed',
        ], array_map(
            static fn ($event): string => $event->eventName,
            $events
        ));
    }

    public function test_illegal_transition_throws_business_exception_and_does_not_append_logs(): void
    {
        [$service, $eventRepository, $stateLogRepository] = $this->makeService();

        $service->createOrder(['order_no' => 'ORD-STATE-003']);

        try {
            $service->completeOrder('ORD-STATE-003');
            $this->fail('Expected business exception was not thrown.');
        } catch (OrderStateTransitionException $exception) {
            $this->assertStringContainsString('Invalid order state transition', $exception->getMessage());
            $this->assertStringContainsString('complete_order', $exception->getMessage());
        }

        $this->assertCount(1, $stateLogRepository->listByOrderNo('ORD-STATE-003'));
        $this->assertCount(1, $eventRepository->listByOrderNo('ORD-STATE-003'));
    }

    public function test_refund_flow_records_request_and_refund_events(): void
    {
        [$service, $eventRepository, $stateLogRepository] = $this->makeService();

        $service->createOrder(['order_no' => 'ORD-STATE-004']);
        $service->markPaid('ORD-STATE-004');
        $service->startOrder('ORD-STATE-004');
        $service->confirmFinish('ORD-STATE-004');
        $service->requestRefund('ORD-STATE-004', ['refund_reason' => 'device_failure']);
        $refunded = $service->refundOrder('ORD-STATE-004', ['refund_no' => 'RF-1001']);

        $this->assertSame(OrderStatus::REFUNDED->value, $refunded['order']->status);
        $this->assertSame([
            'order.created',
            'order.paid',
            'order.started',
            'order.finish_confirmed',
            'order.refund_requested',
            'order.refunded',
        ], array_map(
            static fn ($event): string => $event->eventName,
            $eventRepository->listByOrderNo('ORD-STATE-004')
        ));
        $this->assertCount(6, $stateLogRepository->listByOrderNo('ORD-STATE-004'));
    }

    /**
     * @return array{OrderApplicationService, InMemoryOrderEventRepository, InMemoryOrderStateLogRepository}
     */
    private function makeService(): array
    {
        $orderRepository = new InMemoryOrderRepository();
        $eventRepository = new InMemoryOrderEventRepository();
        $stateLogRepository = new InMemoryOrderStateLogRepository();

        return [
            new OrderApplicationService(
                orderRepository: $orderRepository,
                orderStateMachine: new OrderStateMachine(),
                orderEventRecorder: new OrderEventRecorder($eventRepository),
                orderStateLogRecorder: new OrderStateLogRecorder($stateLogRepository),
            ),
            $eventRepository,
            $stateLogRepository,
        ];
    }
}
