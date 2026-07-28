<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Order\Application\Services;

use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\OrderCenter\Application\Services\OrderApplicationService;
use App\Modules\OrderCenter\Application\Services\OrderEventRecorder;
use App\Modules\OrderCenter\Application\Services\OrderStateLogRecorder;
use App\Modules\OrderCenter\Domain\StateMachines\OrderStateMachine;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderEventRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderRepository;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderStateLogRepository;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderApplicationServicePersistenceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('order_state_logs');
        Schema::dropIfExists('order_amount_snapshots');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('migrations');
        Schema::enableForeignKeyConstraints();

        Artisan::call('migrate:install');
        Artisan::call('migrate', [
            '--path' => 'database/migrations/order',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_order_state_machine_persists_order_logs_and_events_through_db_repositories(): void
    {
        $service = new OrderApplicationService(
            orderRepository: new EloquentOrderRepository(),
            orderStateMachine: new OrderStateMachine(),
            orderEventRecorder: new OrderEventRecorder(new EloquentOrderEventRepository()),
            orderStateLogRecorder: new OrderStateLogRecorder(new EloquentOrderStateLogRepository()),
        );

        $created = $service->createOrder([
            'order_no' => 'ORD-PERSIST-001',
            'store_id' => 88,
            'room_id' => 99,
            'original_amount' => '66.00',
        ]);
        $completed = $service->markPaid('ORD-PERSIST-001');

        $this->assertSame(OrderStatus::PENDING_PAYMENT->value, $created['order']->status);
        $this->assertSame(OrderStatus::PAID->value, $completed['order']->status);

        $this->assertDatabaseHas('orders', [
            'order_no' => 'ORD-PERSIST-001',
            'status' => OrderStatus::PAID->value,
        ]);
        $this->assertDatabaseHas('order_state_logs', [
            'order_no' => 'ORD-PERSIST-001',
            'action' => 'create_order',
            'to_state' => OrderStatus::PENDING_PAYMENT->value,
        ]);
        $this->assertDatabaseHas('order_state_logs', [
            'order_no' => 'ORD-PERSIST-001',
            'action' => 'mark_paid',
            'to_state' => OrderStatus::PAID->value,
        ]);
        $this->assertDatabaseHas('order_events', [
            'order_no' => 'ORD-PERSIST-001',
            'event_name' => 'order.created',
        ]);
        $this->assertDatabaseHas('order_events', [
            'order_no' => 'ORD-PERSIST-001',
            'event_name' => 'order.paid',
        ]);
    }
}
