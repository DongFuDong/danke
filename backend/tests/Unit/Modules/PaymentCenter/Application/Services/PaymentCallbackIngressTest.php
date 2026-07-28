<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Application\Services\LegacyCallbackBridgeService;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackAppService;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackEventPublisher;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackIngress;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackLockService;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackLogService;
use App\Modules\PaymentCenter\Application\Services\PaymentCenterService;
use App\Modules\PaymentCenter\Application\Services\PaymentReconcileService;
use App\Modules\PaymentCenter\Domain\DTO\PaymentCallbackIngressDto;
use App\Modules\PaymentCenter\Domain\Entities\PaymentOrder;
use App\Modules\PaymentCenter\Domain\Entities\PaymentRefund;
use App\Modules\PaymentCenter\Domain\Enums\PaymentChannel;
use App\Modules\PaymentCenter\Domain\Enums\PaymentCompensationStatus;
use App\Modules\PaymentCenter\Domain\Enums\PaymentProcessStage;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use App\Modules\PaymentCenter\Domain\Enums\PaymentStatus;
use App\Shared\Support\Idempotency\IdempotencyService;
use App\Shared\Support\Lock\LockService;
use App\Shared\ValueObjects\Money;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Shared\Support\Idempotency\InMemoryIdempotencyRecordRepository;
use Tests\Unit\Shared\Support\Lock\InMemoryLockStore;

class PaymentCallbackIngressTest extends TestCase
{
    public function test_duplicate_payment_callback_replays_without_duplicate_publish(): void
    {
        $published = [];
        $ingress = $this->makeIngress(
            orders: [new PaymentOrder(
                id: 1,
                paymentOrderNo: 'PAY-7001',
                businessNo: 'ORDER-7001',
                scene: PaymentScene::ORDER_CREATE,
                status: PaymentStatus::PENDING,
                requestedAmount: Money::fromDecimal('88.00'),
                paidAmount: Money::zero(),
            )],
            refunds: [],
            published: $published,
        );

        $payload = [
            'callback_type' => 'payment',
            'out_trade_no' => 'ORDER-7001',
            'channel_trade_no' => 'WX-7001',
            'payment_order_no' => 'PAY-7001',
            'business_no' => 'ORDER-7001',
            'scene' => 'order_create',
            'requested_amount' => '88.00',
            'settled_amount' => '88.00',
            'status' => 'paid',
            'signature' => 'valid-signature',
        ];

        $first = $ingress->ingress(new PaymentCallbackIngressDto(PaymentChannel::WECHAT, $payload));
        $second = $ingress->ingress(new PaymentCallbackIngressDto(PaymentChannel::WECHAT, $payload));

        $this->assertTrue($first->accepted);
        $this->assertSame(PaymentProcessStage::EVENT_PUBLISHED, $first->processStage);
        $this->assertFalse($first->wasReplayed);
        $this->assertTrue($second->accepted);
        $this->assertTrue($second->wasReplayed);
        $this->assertCount(1, $published);
    }

    public function test_duplicate_refund_callback_replays_without_duplicate_publish(): void
    {
        $published = [];
        $ingress = $this->makeIngress(
            orders: [],
            refunds: [new PaymentRefund(
                id: 1,
                paymentRefundNo: 'RF-7002',
                paymentOrderNo: 'PAY-7002',
                businessNo: 'ORDER-7002',
                scene: PaymentScene::BOOKING_CANCEL_REFUND,
                status: PaymentStatus::REFUNDING,
                amount: Money::fromDecimal('20.00'),
                channel: PaymentChannel::WECHAT,
            )],
            published: $published,
        );

        $payload = [
            'callback_type' => 'refund',
            'out_trade_no' => 'ORDER-7002',
            'out_refund_no' => 'RF-7002',
            'channel_refund_no' => 'WX-RF-7002',
            'payment_order_no' => 'PAY-7002',
            'business_no' => 'ORDER-7002',
            'scene' => 'booking_cancel_refund',
            'requested_amount' => '20.00',
            'settled_amount' => '20.00',
            'status' => 'refunded',
            'signature' => 'valid-signature',
        ];

        $first = $ingress->ingress(new PaymentCallbackIngressDto(PaymentChannel::WECHAT, $payload));
        $second = $ingress->ingress(new PaymentCallbackIngressDto(PaymentChannel::WECHAT, $payload));

        $this->assertTrue($first->accepted);
        $this->assertTrue($second->wasReplayed);
        $this->assertCount(1, $published);
    }

    public function test_amount_mismatch_goes_to_manual_action_and_reconcile(): void
    {
        $published = [];
        $ingress = $this->makeIngress(
            orders: [new PaymentOrder(
                id: 1,
                paymentOrderNo: 'PAY-7003',
                businessNo: 'ORDER-7003',
                scene: PaymentScene::ORDER_CREATE,
                status: PaymentStatus::PENDING,
                requestedAmount: Money::fromDecimal('88.00'),
                paidAmount: Money::zero(),
            )],
            refunds: [],
            published: $published,
        );

        $result = $ingress->ingress(new PaymentCallbackIngressDto(PaymentChannel::WECHAT, [
            'callback_type' => 'payment',
            'out_trade_no' => 'ORDER-7003',
            'channel_trade_no' => 'WX-7003',
            'payment_order_no' => 'PAY-7003',
            'business_no' => 'ORDER-7003',
            'scene' => 'order_create',
            'requested_amount' => '99.00',
            'settled_amount' => '99.00',
            'status' => 'paid',
            'signature' => 'valid-signature',
        ]));

        $this->assertFalse($result->accepted);
        $this->assertTrue($result->needsManualAction);
        $this->assertTrue($result->needsReconcile);
        $this->assertSame(PaymentCompensationStatus::FAILED, $result->compensationStatus);
        $this->assertSame(PaymentProcessStage::MANUAL_ACTION_REQUIRED, $result->processStage);
        $this->assertStringContainsString('amount', strtolower((string) $result->result['message']));
    }

    public function test_order_not_found_goes_to_manual_action(): void
    {
        $published = [];
        $ingress = $this->makeIngress([], [], $published);

        $result = $ingress->ingress(new PaymentCallbackIngressDto(PaymentChannel::WECHAT, [
            'callback_type' => 'payment',
            'out_trade_no' => 'ORDER-MISSING',
            'channel_trade_no' => 'WX-MISSING',
            'payment_order_no' => 'PAY-MISSING',
            'business_no' => 'ORDER-MISSING',
            'scene' => 'order_create',
            'requested_amount' => '88.00',
            'settled_amount' => '88.00',
            'status' => 'paid',
            'signature' => 'valid-signature',
        ]));

        $this->assertFalse($result->accepted);
        $this->assertTrue($result->needsManualAction);
        $this->assertStringContainsString('does not exist', (string) $result->result['message']);
    }

    public function test_completed_status_replays_without_duplicate_publish(): void
    {
        $published = [];
        $ingress = $this->makeIngress(
            orders: [new PaymentOrder(
                id: 1,
                paymentOrderNo: 'PAY-7004',
                businessNo: 'ORDER-7004',
                scene: PaymentScene::ORDER_CREATE,
                status: PaymentStatus::PAID,
                requestedAmount: Money::fromDecimal('88.00'),
                paidAmount: Money::fromDecimal('88.00'),
                paidChannel: PaymentChannel::WECHAT,
            )],
            refunds: [],
            published: $published,
        );

        $result = $ingress->ingress(new PaymentCallbackIngressDto(PaymentChannel::WECHAT, [
            'callback_type' => 'payment',
            'out_trade_no' => 'ORDER-7004',
            'channel_trade_no' => 'WX-7004',
            'payment_order_no' => 'PAY-7004',
            'business_no' => 'ORDER-7004',
            'scene' => 'order_create',
            'requested_amount' => '88.00',
            'settled_amount' => '88.00',
            'status' => 'paid',
            'signature' => 'valid-signature',
        ]));

        $this->assertTrue($result->accepted);
        $this->assertTrue($result->wasReplayed);
        $this->assertCount(0, $published);
    }

    public function test_out_of_order_callback_goes_to_manual_action(): void
    {
        $published = [];
        $ingress = $this->makeIngress(
            orders: [new PaymentOrder(
                id: 1,
                paymentOrderNo: 'PAY-7004B',
                businessNo: 'ORDER-7004B',
                scene: PaymentScene::ORDER_CREATE,
                status: PaymentStatus::CANCELLED,
                requestedAmount: Money::fromDecimal('88.00'),
                paidAmount: Money::zero(),
            )],
            refunds: [],
            published: $published,
        );

        $result = $ingress->ingress(new PaymentCallbackIngressDto(PaymentChannel::WECHAT, [
            'callback_type' => 'payment',
            'out_trade_no' => 'ORDER-7004B',
            'channel_trade_no' => 'WX-7004B',
            'payment_order_no' => 'PAY-7004B',
            'business_no' => 'ORDER-7004B',
            'scene' => 'order_create',
            'requested_amount' => '88.00',
            'settled_amount' => '88.00',
            'status' => 'paid',
            'signature' => 'valid-signature',
        ]));

        $this->assertFalse($result->accepted);
        $this->assertTrue($result->needsManualAction);
        $this->assertTrue($result->needsReconcile);
        $this->assertStringContainsString('cannot transition', strtolower((string) $result->result['message']));
    }

    public function test_event_publish_failure_marks_manual_action_and_compensation(): void
    {
        $eventPublisher = new PaymentCallbackEventPublisher(static function (): void {
            throw new \RuntimeException('publish failed');
        });

        $published = [];
        $ingress = $this->makeIngress(
            orders: [new PaymentOrder(
                id: 1,
                paymentOrderNo: 'PAY-7005',
                businessNo: 'ORDER-7005',
                scene: PaymentScene::ORDER_CREATE,
                status: PaymentStatus::PENDING,
                requestedAmount: Money::fromDecimal('88.00'),
                paidAmount: Money::zero(),
            )],
            refunds: [],
            published: $published,
            eventPublisher: $eventPublisher,
        );

        $result = $ingress->ingress(new PaymentCallbackIngressDto(PaymentChannel::WECHAT, [
            'callback_type' => 'payment',
            'out_trade_no' => 'ORDER-7005',
            'channel_trade_no' => 'WX-7005',
            'payment_order_no' => 'PAY-7005',
            'business_no' => 'ORDER-7005',
            'scene' => 'order_create',
            'requested_amount' => '88.00',
            'settled_amount' => '88.00',
            'status' => 'paid',
            'signature' => 'valid-signature',
        ]));

        $this->assertFalse($result->accepted);
        $this->assertTrue($result->needsManualAction);
        $this->assertSame(PaymentCompensationStatus::FAILED, $result->compensationStatus);
    }

    public function test_legacy_and_new_entry_share_same_idempotent_hit(): void
    {
        $published = [];
        $idempotencyService = new IdempotencyService(new InMemoryIdempotencyRecordRepository());
        $ingress = $this->makeIngress(
            orders: [new PaymentOrder(
                id: 1,
                paymentOrderNo: 'PAY-7006',
                businessNo: 'ORDER-7006',
                scene: PaymentScene::ORDER_CREATE,
                status: PaymentStatus::PENDING,
                requestedAmount: Money::fromDecimal('68.00'),
                paidAmount: Money::zero(),
            )],
            refunds: [],
            published: $published,
            idempotencyService: $idempotencyService,
        );

        $bridge = new LegacyCallbackBridgeService($ingress);
        $payload = [
            'callback_type' => 'payment',
            'out_trade_no' => 'ORDER-7006',
            'channel_trade_no' => 'WX-7006',
            'payment_order_no' => 'PAY-7006',
            'business_no' => 'ORDER-7006',
            'scene' => 'order_create',
            'requested_amount' => '68.00',
            'settled_amount' => '68.00',
            'status' => 'paid',
            'signature' => 'valid-signature',
        ];

        $legacy = $bridge->bridge('notify', PaymentChannel::WECHAT, $payload);
        $direct = $ingress->ingress(new PaymentCallbackIngressDto(PaymentChannel::WECHAT, $payload));

        $this->assertTrue($legacy->accepted);
        $this->assertTrue($direct->wasReplayed);
        $this->assertCount(1, $published);
    }

    /**
     * @param list<PaymentOrder> $orders
     * @param list<PaymentRefund> $refunds
     * @param list<object> $published
     */
    private function makeIngress(
        array $orders,
        array $refunds,
        array &$published,
        ?PaymentCallbackEventPublisher $eventPublisher = null,
        ?IdempotencyService $idempotencyService = null,
    ): PaymentCallbackIngress {
        $orderRepository = new InMemoryPaymentOrderRepository(...$orders);
        $refundRepository = new InMemoryPaymentRefundRepository(...$refunds);
        $logRepository = new InMemoryPaymentCallbackLogRepository();

        $eventPublisher ??= new PaymentCallbackEventPublisher(static function (object $event) use (&$published): void {
            $published[] = $event;
        });

        $idempotencyService ??= new IdempotencyService(new InMemoryIdempotencyRecordRepository());

        $appService = new PaymentCallbackAppService(
            paymentCenterService: new PaymentCenterService(),
            eventPublisher: $eventPublisher,
            reconcileService: new PaymentReconcileService(),
            idempotencyService: $idempotencyService,
            orderRepository: $orderRepository,
            refundRepository: $refundRepository,
        );

        return new PaymentCallbackIngress(
            appService: $appService,
            logService: new PaymentCallbackLogService($logRepository),
            lockService: new PaymentCallbackLockService(
                new LockService(new InMemoryLockStore())
            ),
        );
    }
}
