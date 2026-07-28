<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\OrderCenter\Application\Services;

use App\Modules\OrderCenter\Application\Services\OrderApplicationService;
use App\Modules\OrderCenter\Application\Services\OrderEventRecorder;
use App\Modules\OrderCenter\Application\Services\OrderQueryService;
use App\Modules\OrderCenter\Domain\StateMachines\OrderStateMachine;
use App\Modules\OrderCenter\Infrastructure\Repositories\InMemoryOrderRepository;
use PHPUnit\Framework\TestCase;

class OrderApplicationServiceTest extends TestCase
{
    public function test_create_order_routes_write_side_through_state_machine_and_repository(): void
    {
        $repository = new InMemoryOrderRepository();
        $service = new OrderApplicationService(
            orderRepository: $repository,
            orderStateMachine: new OrderStateMachine(),
            orderEventRecorder: new OrderEventRecorder(),
        );

        $result = $service->createOrder([
            'order_no' => 'ORDER-1001',
            'member_id' => 9,
            'store_id' => 3001,
            'original_amount' => 88,
        ]);

        $this->assertSame('create_order', $result['action']);
        $this->assertSame(OrderStateMachine::STATE_PENDING_PAYMENT, $result['order']->status);
        $this->assertSame('order.created', $result['event']->eventName);
        $this->assertSame('ORDER-1001', $repository->findByOrderNo('ORDER-1001')?->orderNo);
    }

    public function test_query_service_is_separate_from_write_service(): void
    {
        $repository = new InMemoryOrderRepository();
        $applicationService = new OrderApplicationService(
            orderRepository: $repository,
            orderStateMachine: new OrderStateMachine(),
            orderEventRecorder: new OrderEventRecorder(),
        );
        $queryService = new OrderQueryService($repository);

        $applicationService->createOrder([
            'order_no' => 'ORDER-2002',
            'member_id' => 11,
            'store_id' => 3002,
        ]);

        $result = $queryService->getOrderDetail('ORDER-2002');

        $this->assertSame('backoffice_order_detail', $result['surface']);
        $this->assertSame('order_detail', $result['action']);
        $this->assertSame('ORDER-2002', $result['detail']['order_no']);
        $this->assertArrayHasKey('basic_info', $result['detail']);
        $this->assertArrayHasKey('amount_info', $result['detail']);
        $this->assertArrayHasKey('status_timeline', $result['detail']);
    }
}
