<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Reconciliation\Application\Services;

use App\Modules\PaymentCenter\Application\Services\PaymentCallbackReplayService;
use App\Modules\PaymentCenter\Application\Services\PaymentCallbackSyncService;
use App\Modules\PaymentCenter\Application\Services\PaymentCompensationCommandService;
use App\Modules\PaymentCenter\Application\Services\PaymentReconcileService;
use App\Modules\Reconciliation\Application\Services\AlertAnalysisRuleEngine;
use App\Modules\Reconciliation\Application\Services\ChannelStatementService;
use App\Modules\Reconciliation\Application\Services\FinancialReportCenter;
use App\Modules\Reconciliation\Application\Services\FunnelSnapshotBuilder;
use App\Modules\Reconciliation\Application\Services\ReconciliationRunService;
use App\Modules\Reconciliation\Application\Services\SnapshotBuilder;
use App\Modules\Reconciliation\Application\Services\SupplementaryReplayService;
use App\Modules\Reconciliation\Domain\DTO\ChannelStatementBatchDto;
use App\Modules\Reconciliation\Domain\DTO\ReconciliationReplayRequestDto;
use PHPUnit\Framework\TestCase;

class ReconciliationCenterTest extends TestCase
{
    public function test_missing_order_is_identified_when_channel_fact_exists_but_local_fact_is_missing(): void
    {
        $service = new ReconciliationRunService();

        $result = $service->reconcile(
            runNo: 'RUN-PAY-1',
            runType: 'payment',
            localFacts: [],
            channelFacts: [[
                'channel_trade_no' => 'CH-1001',
                'amount' => '10.00',
                'status' => 'success',
            ]],
        );

        $this->assertCount(1, $result['differences']);
        $this->assertSame('missing_local_fact', $result['differences'][0]['difference_type']);
    }

    public function test_duplicate_order_is_identified_by_duplicate_count(): void
    {
        $service = new ReconciliationRunService();

        $result = $service->reconcile(
            runNo: 'RUN-PAY-2',
            runType: 'payment',
            localFacts: [[
                'payment_order_no' => 'PO-1002',
                'amount' => '20.00',
                'status' => 'success',
                'duplicate_count' => 2,
            ]],
            channelFacts: [[
                'payment_order_no' => 'PO-1002',
                'amount' => '20.00',
                'status' => 'success',
            ]],
        );

        $this->assertSame('duplicate_fact', $result['differences'][0]['difference_type']);
    }

    public function test_amount_difference_and_status_difference_are_identified(): void
    {
        $service = new ReconciliationRunService();

        $amountResult = $service->reconcile(
            runNo: 'RUN-PAY-3',
            runType: 'payment',
            localFacts: [[
                'payment_order_no' => 'PO-1003',
                'amount' => '20.00',
                'status' => 'success',
            ]],
            channelFacts: [[
                'payment_order_no' => 'PO-1003',
                'amount' => '30.00',
                'status' => 'success',
            ]],
        );
        $statusResult = $service->reconcile(
            runNo: 'RUN-PAY-4',
            runType: 'payment',
            localFacts: [[
                'payment_order_no' => 'PO-1004',
                'amount' => '20.00',
                'status' => 'success',
            ]],
            channelFacts: [[
                'payment_order_no' => 'PO-1004',
                'amount' => '20.00',
                'status' => 'failed',
            ]],
        );

        $this->assertSame('amount_mismatch', $amountResult['differences'][0]['difference_type']);
        $this->assertSame('status_mismatch', $statusResult['differences'][0]['difference_type']);
    }

    public function test_channel_statement_import_normalizes_rows(): void
    {
        $service = new ChannelStatementService();
        $result = $service->import(new ChannelStatementBatchDto(
            batchNo: 'BATCH-1',
            channelType: 'wechat',
            statementType: 'payment',
            statementDate: '2026-06-05',
            rawRows: [[
                'channel_trade_no' => 'CH-2001',
                'payment_order_no' => 'PO-2001',
                'amount' => '88',
                'status' => 'SUCCESS',
                'business_type' => 'payment',
            ]],
        ));

        $this->assertSame('imported', $result['batch']['status']);
        $this->assertSame('88.00', $result['records'][0]->amount);
    }

    public function test_missing_local_fact_replay_uses_payment_compensation_path(): void
    {
        $service = new SupplementaryReplayService(
            new PaymentCompensationCommandService(new PaymentReconcileService()),
            new PaymentCallbackReplayService(new PaymentCallbackSyncService()),
        );

        $result = $service->replayMissingLocalFact(channelTradeNo: 'CH-3001', paymentOrderNo: 'PO-3001');

        $this->assertSame('manual_replay', $result['action']);
        $this->assertSame('CH-3001', $result['channel_trade_no']);
    }

    public function test_missing_projection_replay_uses_callback_replay_path(): void
    {
        $service = new SupplementaryReplayService(
            new PaymentCompensationCommandService(new PaymentReconcileService()),
            new PaymentCallbackReplayService(new PaymentCallbackSyncService()),
        );

        $result = $service->replayMissingProjection('PO-4001');

        $this->assertSame('replay_success_event', $result['action']);
        $this->assertSame('PO-4001', $result['payment_order_no']);
    }

    public function test_replay_dispatches_projection_mode_from_replay_request(): void
    {
        $service = new SupplementaryReplayService(
            new PaymentCompensationCommandService(new PaymentReconcileService()),
            new PaymentCallbackReplayService(new PaymentCallbackSyncService()),
        );

        $result = $service->replay(new ReconciliationReplayRequestDto(
            replayType: 'missing_projection',
            paymentOrderNo: 'PO-5001',
        ));

        $this->assertSame('replay_success_event', $result['action']);
        $this->assertSame('payment', $result['callback_type']);
        $this->assertSame('PO-5001', $result['payment_order_no']);
    }

    public function test_third_party_coupon_writeoff_is_visible_on_dashboard_but_excluded_from_payment_amount(): void
    {
        $reportCenter = new FinancialReportCenter(
            new SnapshotBuilder(),
            new FunnelSnapshotBuilder(),
        );

        $result = $reportCenter->dashboard(
            paymentFacts: [[
                'payment_amount' => '100.00',
                'refund_amount' => '20.00',
            ]],
            thirdPartyCouponFacts: [[
                'amount' => '30.00',
            ]],
        );

        $this->assertSame('100.00', $result['payment_amount']);
        $this->assertSame('30.00', $result['third_party_coupon_writeoff_amount']);
    }

    public function test_alert_engine_triggers_event_when_metric_exceeds_threshold(): void
    {
        $engine = new AlertAnalysisRuleEngine();

        $events = $engine->evaluate(
            rules: [[
                'rule_code' => 'ALERT-1',
                'metric_code' => 'payment_amount',
                'threshold' => 50,
            ]],
            facts: [[
                'metric_code' => 'payment_amount',
                'metric_value' => '80',
            ]],
        );

        $this->assertCount(1, $events);
        $this->assertSame('ALERT-1', $events[0]['rule_code']);
    }
}
