<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Billing\Application\Services;

use App\Modules\Billing\Application\Services\DefaultAgentProfitSharingStrategy;
use App\Modules\Billing\Application\Services\DefaultPlatformCommissionStrategy;
use App\Modules\Billing\Application\Services\DefaultStoreRevenueStrategy;
use App\Modules\Billing\Application\Services\MonetaryBreakdownAssembler;
use App\Modules\Billing\Application\Services\PaymentCompositionAdapter;
use App\Modules\Billing\Application\Services\ProfitSharingCalculator;
use App\Modules\Billing\Application\Services\RefundAmountCalculator;
use App\Modules\Billing\Application\Services\RefundSettlementAdjustmentFlow;
use App\Modules\Billing\Application\Services\RenewalAmountCalculator;
use App\Modules\Billing\Application\Services\SettlementBasisCalculator;
use App\Modules\Billing\Application\Services\SettlementReversalGenerator;
use App\Modules\Billing\Domain\DTO\RefundAmountCalculationRequestDto;
use App\Modules\Settlement\Application\Services\SettlementCalculator;
use App\Modules\Settlement\Domain\Events\RefundSucceededForSettlement;
use PHPUnit\Framework\TestCase;

class MonetaryCalculationTest extends TestCase
{
    public function test_before_after_snapshot_delta_generates_renewal_amount(): void
    {
        $calculator = new RenewalAmountCalculator();

        $result = $calculator->calculate(
            ['summary_amount' => '50.00'],
            ['summary_amount' => '80.00']
        );

        $this->assertSame('30.00', $result['renewal_amount']);
        $this->assertSame('renewal_charge', $result['status']);
    }

    public function test_negative_renewal_delta_turns_into_admin_gift(): void
    {
        $calculator = new RenewalAmountCalculator();

        $result = $calculator->calculate(
            ['summary_amount' => '80.00'],
            ['summary_amount' => '50.00']
        );

        $this->assertSame('0.00', $result['renewal_amount']);
        $this->assertSame('30.00', $result['admin_gift_amount']);
        $this->assertSame('admin_gift', $result['status']);
    }

    public function test_unstarted_refund_can_fully_refund_without_penalty(): void
    {
        $calculator = new RefundAmountCalculator();

        $result = $calculator->calculate(new RefundAmountCalculationRequestDto(
            businessOrderNo: 'ORD-1001',
            requestedAmount: '100.00',
            paidAmount: '100.00',
            metadata: ['refund_scene' => 'cancel_refund'],
        ));

        $this->assertSame('100.00', $result->approvedAmount);
        $this->assertFalse($result->exceedsLimit);
    }

    public function test_in_use_refund_keeps_partial_refund_structure(): void
    {
        $calculator = new RefundAmountCalculator();

        $result = $calculator->calculate(new RefundAmountCalculationRequestDto(
            businessOrderNo: 'ORD-1002',
            requestedAmount: '30.00',
            paidAmount: '80.00',
            metadata: ['refund_scene' => 'in_use_abnormal_refund'],
        ));

        $this->assertSame('30.00', $result->approvedAmount);
        $this->assertSame('in_use_abnormal_refund', $result->metadata['monetary_breakdown']['metadata']['scene']);
    }

    public function test_finished_abnormal_refund_uses_after_sale_scene(): void
    {
        $calculator = new RefundAmountCalculator();

        $result = $calculator->calculate(new RefundAmountCalculationRequestDto(
            businessOrderNo: 'ORD-1003',
            requestedAmount: '20.00',
            paidAmount: '50.00',
            metadata: ['refund_scene' => 'after_sale_partial_refund'],
        ));

        $this->assertSame('after_sale_partial_refund', $result->metadata['monetary_breakdown']['metadata']['scene']);
    }

    public function test_principal_balance_can_participate_in_settlement_base(): void
    {
        $calculator = new SettlementBasisCalculator();

        $result = $calculator->calculate(
            [
                'channel_paid_amount' => '60.00',
                'principal_balance_paid_amount' => '15.00',
                'gift_balance_paid_amount' => '10.00',
            ],
            [
                'include_principal_balance_flag' => true,
                'include_gift_balance_flag' => false,
                'include_third_party_subsidy_flag' => false,
            ]
        );

        $this->assertSame('75.00', $result['settlement_base_amount']);
    }

    public function test_gift_balance_is_excluded_from_settlement_by_default(): void
    {
        $calculator = new SettlementBasisCalculator();

        $result = $calculator->calculate(
            [
                'channel_paid_amount' => '60.00',
                'gift_balance_paid_amount' => '10.00',
            ],
            []
        );

        $this->assertSame('60.00', $result['settlement_base_amount']);
    }

    public function test_third_party_voucher_is_excluded_from_settlement_by_default(): void
    {
        $calculator = new SettlementBasisCalculator();

        $result = $calculator->calculate(
            [
                'channel_paid_amount' => '60.00',
                'third_party_subsidy_amount' => '8.00',
            ],
            []
        );

        $this->assertSame('60.00', $result['settlement_base_amount']);
    }

    public function test_refund_succeeded_generates_negative_settlement_entry(): void
    {
        $generator = new SettlementReversalGenerator();

        $result = $generator->generate(
            new RefundSucceededForSettlement(
                refundNo: 'RF-2001',
                orderNo: 'ORD-2001',
                refundAmount: '18.00'
            ),
            [
                'entry_no' => 'STE-2001',
                'platform_amount' => '3.00',
                'franchisee_amount' => '12.00',
                'agent_amount' => '3.00',
            ]
        );

        $this->assertSame('refund_reversal', $result['entry_type']);
        $this->assertSame('-18.00', $result['gross_amount']);
    }

    public function test_online_balance_and_mixed_payment_modes_are_distinguished(): void
    {
        $adapter = new PaymentCompositionAdapter();

        $online = $adapter->adapt(['channel_paid_amount' => '88.00']);
        $balance = $adapter->adapt(['principal_balance_paid_amount' => '20.00']);
        $mixed = $adapter->adapt([
            'channel_paid_amount' => '50.00',
            'gift_balance_paid_amount' => '10.00',
        ]);

        $this->assertSame('online_only', $online['payment_mode']);
        $this->assertSame('balance_only', $balance['payment_mode']);
        $this->assertSame('mixed_payment', $mixed['payment_mode']);
    }

    public function test_settled_order_uses_posted_reversal_path(): void
    {
        $flow = new RefundSettlementAdjustmentFlow();

        $result = $flow->handle(['settlement_posted' => true]);

        $this->assertSame('posted_reversal', $result['path']);
    }

    public function test_over_refund_is_blocked(): void
    {
        $calculator = new RefundAmountCalculator();

        $result = $calculator->calculate(new RefundAmountCalculationRequestDto(
            businessOrderNo: 'ORD-3001',
            requestedAmount: '120.00',
            paidAmount: '100.00',
        ));

        $this->assertTrue($result->exceedsLimit);
        $this->assertSame('100.00', $result->approvedAmount);
    }

    public function test_coupon_reversal_does_not_enter_cash_refund(): void
    {
        $calculator = new RefundAmountCalculator();

        $result = $calculator->calculate(new RefundAmountCalculationRequestDto(
            businessOrderNo: 'ORD-3002',
            requestedAmount: '20.00',
            paidAmount: '20.00',
            metadata: [
                'contains_coupon_reversal_only' => true,
                'coupon_deduct_amount' => '20.00',
                'channel_paid_amount' => '20.00',
            ],
        ));

        $this->assertSame('0.00', $result->metadata['channel_refunded_amount']);
        $this->assertSame('20.00', $result->metadata['coupon_reversal_amount']);
    }
}
