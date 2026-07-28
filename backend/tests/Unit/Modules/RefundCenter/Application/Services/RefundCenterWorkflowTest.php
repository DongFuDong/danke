<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\RefundCenter\Application\Services;

use App\Modules\Billing\Application\Services\PlaceholderRefundAmountCalculator;
use App\Modules\RefundCenter\Application\Services\OfflineManualRefundExecutor;
use App\Modules\RefundCenter\Application\Services\OriginalRefundExecutor;
use App\Modules\RefundCenter\Application\Services\RefundEventPublisher;
use App\Modules\RefundCenter\Application\Services\RefundExecutionService;
use App\Modules\RefundCenter\Application\Services\RefundOperationLogService;
use App\Modules\RefundCenter\Application\Services\RefundOrderService;
use App\Modules\RefundCenter\Application\Services\RefundPolicyService;
use App\Modules\RefundCenter\Application\Services\RefundResultSyncService;
use App\Modules\RefundCenter\Application\Services\RefundReviewService;
use App\Modules\RefundCenter\Domain\DTO\OfflineRefundCompletionDto;
use App\Modules\RefundCenter\Domain\DTO\RefundApplicationDto;
use App\Modules\RefundCenter\Domain\DTO\RefundExecutionDto;
use App\Modules\RefundCenter\Domain\DTO\RefundItemPayloadDto;
use App\Modules\RefundCenter\Domain\DTO\RefundReplayDto;
use App\Modules\RefundCenter\Domain\DTO\RefundReviewDto;
use App\Modules\RefundCenter\Domain\Entities\RefundOrder;
use App\Modules\RefundCenter\Domain\Enums\RefundChannelType;
use App\Modules\RefundCenter\Domain\Enums\RefundReviewDecision;
use App\Modules\RefundCenter\Domain\Enums\RefundStatus;
use App\Modules\RefundCenter\Domain\Exceptions\RefundAmountExceededException;
use App\Modules\RefundCenter\Domain\Exceptions\RefundExecutionNotAllowedException;
use App\Modules\RefundCenter\Domain\StateMachines\RefundStateMachine;
use App\Modules\Settlement\Application\Services\PlaceholderRefundReleasePrecheckService;
use App\Shared\Support\Idempotency\IdempotencyService;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Shared\Support\Idempotency\InMemoryIdempotencyRecordRepository;

class RefundCenterWorkflowTest extends TestCase
{
    public function test_full_refund_request_and_success_flow(): void
    {
        [$orderService, $reviewService, $executionService, $syncService] = $this->makeServices();

        $order = $orderService->requestRefund($this->application('RF-8001', '100.00'));
        $approved = $reviewService->review($order, new RefundReviewDto(
            refundNo: 'RF-8001',
            decision: RefundReviewDecision::APPROVE,
            approvedAmount: '100.00',
        ));

        $record = $executionService->startRefundExecution($approved, new RefundExecutionDto(
            refundNo: 'RF-8001',
            channelType: RefundChannelType::ORIGINAL_PAYMENT,
        ));
        $record = new \App\Modules\RefundCenter\Domain\Entities\RefundChannelRecord(
            id: $record->id,
            channelRecordNo: $record->channelRecordNo,
            refundNo: $record->refundNo,
            channelType: $record->channelType,
            status: 'succeeded',
            requestedAmount: $record->requestedAmount,
            confirmedAmount: '100.00',
            channelRefundNo: $record->channelRefundNo,
            paymentRefundNo: $record->paymentRefundNo,
            paymentOrderNo: $record->paymentOrderNo,
            idempotencyKey: $record->idempotencyKey,
            requestPayload: $record->requestPayload,
            responsePayload: $record->responsePayload,
            executedAt: $record->executedAt,
            confirmedAt: new \DateTimeImmutable(),
        );

        $result = $syncService->handleRefundSucceeded($approved, $record);

        $this->assertTrue($result['was_executed']);
        $this->assertSame('applied', $result['response_body']['status']);
    }

    public function test_partial_refund_keeps_structure_without_rewrite(): void
    {
        [$orderService, $reviewService] = $this->makeServices();

        $order = $orderService->requestRefund($this->application('RF-8002', '20.00', '100.00', items: [
            new RefundItemPayloadDto('ITEM-1', 'order_item', '20.00'),
        ]));

        $approved = $reviewService->review($order, new RefundReviewDto(
            refundNo: 'RF-8002',
            decision: RefundReviewDecision::APPROVE,
            approvedAmount: '20.00',
        ));

        $this->assertSame('20.00', $approved->approvedAmount);
    }

    public function test_duplicate_refund_request_returns_same_refund_order(): void
    {
        [$orderService] = $this->makeServices();

        $first = $orderService->requestRefund($this->application('RF-8003', '30.00'));
        $second = $orderService->requestRefund($this->application('RF-8003', '30.00'));

        $this->assertSame($first->refundNo, $second->refundNo);
    }

    public function test_excess_refund_is_blocked(): void
    {
        [$orderService] = $this->makeServices();

        $this->expectException(RefundAmountExceededException::class);

        $orderService->requestRefund($this->application('RF-8004', '120.00', '100.00'));
    }

    public function test_settled_order_refund_is_blocked_by_settlement_precheck(): void
    {
        [, $reviewService, $executionService] = $this->makeServices();

        $order = new RefundOrder(
            id: 1,
            refundNo: 'RF-8005',
            businessOrderNo: 'ORDER-8005',
            businessType: 'order',
            status: RefundStatus::APPROVED,
            channelType: RefundChannelType::ORIGINAL_PAYMENT,
            requestedAmount: '18.00',
            approvedAmount: '18.00',
            succeededAmount: '0.00',
            metadata: ['settled' => true],
        );

        $this->expectException(RefundExecutionNotAllowedException::class);

        $executionService->startRefundExecution($order, new RefundExecutionDto(
            refundNo: 'RF-8005',
            channelType: RefundChannelType::ORIGINAL_PAYMENT,
        ));
    }

    public function test_refund_succeeded_can_be_replayed_when_business_not_synced(): void
    {
        [, , $executionService] = $this->makeServices();

        $order = new RefundOrder(
            id: 1,
            refundNo: 'RF-8006',
            businessOrderNo: 'ORDER-8006',
            businessType: 'order',
            status: RefundStatus::SUCCEEDED,
            channelType: RefundChannelType::ORIGINAL_PAYMENT,
            requestedAmount: '18.00',
            approvedAmount: '18.00',
            succeededAmount: '18.00',
        );

        $result = $executionService->replayRefundSucceeded($order, new RefundReplayDto('RF-8006'));

        $this->assertSame('replayed', $result['status']);
    }

    public function test_duplicate_refund_success_sync_only_applies_once(): void
    {
        [$orderService, $reviewService, $executionService, $syncService] = $this->makeServices();

        $order = $orderService->requestRefund($this->application('RF-8007', '12.00'));
        $approved = $reviewService->review($order, new RefundReviewDto(
            refundNo: 'RF-8007',
            decision: RefundReviewDecision::APPROVE,
            approvedAmount: '12.00',
        ));
        $record = new \App\Modules\RefundCenter\Domain\Entities\RefundChannelRecord(
            id: 1,
            channelRecordNo: 'RCR-RF-8007',
            refundNo: 'RF-8007',
            channelType: RefundChannelType::ORIGINAL_PAYMENT,
            status: 'succeeded',
            requestedAmount: '12.00',
            confirmedAmount: '12.00',
        );

        $first = $syncService->handleRefundSucceeded($approved, $record);
        $second = $syncService->handleRefundSucceeded($approved, $record);

        $this->assertTrue($first['was_executed']);
        $this->assertTrue($second['was_replayed']);
    }

    public function test_offline_refund_keeps_manual_trace(): void
    {
        [, , $executionService] = $this->makeServices();

        $order = new RefundOrder(
            id: 1,
            refundNo: 'RF-8008',
            businessOrderNo: 'ORDER-8008',
            businessType: 'order',
            status: RefundStatus::MANUAL_PROCESSING,
            channelType: RefundChannelType::OFFLINE_MANUAL,
            requestedAmount: '15.00',
            approvedAmount: '15.00',
            succeededAmount: '0.00',
        );

        $updated = $executionService->markManualSucceeded($order, new OfflineRefundCompletionDto(
            refundNo: 'RF-8008',
            offlineVoucherNo: 'OFF-8008',
            remark: 'cash paid back',
            operatorId: 9,
        ));

        $this->assertSame(RefundStatus::SUCCEEDED, $updated->status);
        $this->assertSame('OFF-8008', $updated->metadata['offline_voucher_no']);
    }

    public function test_rejected_refund_cannot_execute(): void
    {
        [, , $executionService] = $this->makeServices();

        $order = new RefundOrder(
            id: 1,
            refundNo: 'RF-8009',
            businessOrderNo: 'ORDER-8009',
            businessType: 'order',
            status: RefundStatus::REJECTED,
            channelType: RefundChannelType::ORIGINAL_PAYMENT,
            requestedAmount: '15.00',
            approvedAmount: '0.00',
            succeededAmount: '0.00',
        );

        $this->expectException(RefundExecutionNotAllowedException::class);

        $executionService->startRefundExecution($order, new RefundExecutionDto(
            refundNo: 'RF-8009',
            channelType: RefundChannelType::ORIGINAL_PAYMENT,
        ));
    }

    public function test_writeoff_reverse_never_writes_refund_transactions(): void
    {
        $executor = new OriginalRefundExecutor();
        $order = new RefundOrder(
            id: 1,
            refundNo: 'RF-8010',
            businessOrderNo: 'ORDER-8010',
            businessType: 'order',
            status: RefundStatus::APPROVED,
            channelType: RefundChannelType::ORIGINAL_PAYMENT,
            requestedAmount: '15.00',
            approvedAmount: '15.00',
            succeededAmount: '0.00',
        );

        $this->expectException(RefundExecutionNotAllowedException::class);

        $executor->execute($order, new RefundExecutionDto(
            refundNo: 'RF-8010',
            channelType: RefundChannelType::ORIGINAL_PAYMENT,
            metadata: ['contains_writeoff_reverse' => true],
        ));
    }

    /**
     * @return array{0: RefundOrderService, 1: RefundReviewService, 2: RefundExecutionService, 3: RefundResultSyncService}
     */
    private function makeServices(): array
    {
        $orderRepository = new InMemoryRefundOrderRepository();
        $channelRepository = new InMemoryRefundChannelRecordRepository();
        $operationRepository = new InMemoryRefundOperationLogRepository();
        $published = [];

        $eventPublisher = new RefundEventPublisher(static function (object $event) use (&$published): void {
            $published[] = $event;
        });

        $operationLogService = new RefundOperationLogService($operationRepository);
        $orderService = new RefundOrderService(
            amountCalculator: new PlaceholderRefundAmountCalculator(),
            policyService: new RefundPolicyService(),
            operationLogService: $operationLogService,
            eventPublisher: $eventPublisher,
            refundOrderRepository: $orderRepository,
        );
        $reviewService = new RefundReviewService(
            stateMachine: new RefundStateMachine(),
            operationLogService: $operationLogService,
            eventPublisher: $eventPublisher,
            refundOrderRepository: $orderRepository,
        );
        $executionService = new RefundExecutionService(
            stateMachine: new RefundStateMachine(),
            operationLogService: $operationLogService,
            eventPublisher: $eventPublisher,
            refundReleasePrecheck: new PlaceholderRefundReleasePrecheckService(),
            refundOrderRepository: $orderRepository,
            channelRecordRepository: $channelRepository,
        );
        $syncService = new RefundResultSyncService(
            refundOrderService: $orderService,
            refundReviewService: $reviewService,
            refundExecutionService: $executionService,
            idempotencyService: new IdempotencyService(new InMemoryIdempotencyRecordRepository()),
        );

        return [$orderService, $reviewService, $executionService, $syncService];
    }

    private function application(
        string $refundNo,
        string $requestedAmount,
        string $paidAmount = '100.00',
        array $items = [],
    ): RefundApplicationDto {
        return new RefundApplicationDto(
            refundNo: $refundNo,
            businessOrderNo: 'ORDER-' . substr($refundNo, 3),
            businessType: 'order',
            requestedAmount: $requestedAmount,
            channelType: RefundChannelType::ORIGINAL_PAYMENT,
            items: $items,
            reason: 'after_sale',
            metadata: [
                'paid_amount' => $paidAmount,
                'already_refunded_amount' => '0.00',
            ],
        );
    }
}
