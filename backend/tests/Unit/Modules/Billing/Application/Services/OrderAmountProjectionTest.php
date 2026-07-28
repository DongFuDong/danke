<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Billing\Application\Services;

use App\Modules\Billing\Application\Factories\AmountSnapshotFactory;
use App\Modules\Billing\Application\Services\OrderAmountConsistencyChecker;
use App\Modules\Billing\Application\Services\OrderAmountSummaryProjector;
use PHPUnit\Framework\TestCase;

class OrderAmountProjectionTest extends TestCase
{
    public function test_summary_projector_supports_main_order_and_renewal_suborders(): void
    {
        $factory = new AmountSnapshotFactory();
        $projector = new OrderAmountSummaryProjector();

        $main = $factory->makeMainOrderSnapshot([
            'original_amount' => '100.00',
            'discount_amount' => '10.00',
            'final_amount' => '90.00',
            'paid_amount' => '90.00',
            'summary_amount' => '90.00',
        ]);

        $renewal = $factory->makeRenewalSnapshot([
            'original_amount' => '30.00',
            'final_amount' => '30.00',
            'paid_amount' => '30.00',
            'summary_amount' => '30.00',
        ]);

        $summary = $projector->project($main, [$renewal]);

        $this->assertSame('summary_amount', $summary['snapshot_type']);
        $this->assertSame('120.00', $summary['summary_amount']);
        $this->assertSame('120.00', $summary['paid_amount']);
        $this->assertTrue($summary['supports_main_order_and_renewals']);
    }

    public function test_consistency_checker_flags_summary_amount_mismatch(): void
    {
        $factory = new AmountSnapshotFactory();
        $checker = new OrderAmountConsistencyChecker();

        $main = $factory->makeSummarySnapshot([
            'original_amount' => '50.00',
            'final_amount' => '50.00',
            'summary_amount' => '40.00',
        ]);

        $result = $checker->check($main, [], '40.00');

        $this->assertSame('mismatch', $result['status']);
        $this->assertSame(['summary_amount'], $result['mismatches']);
        $this->assertTrue($result['supports_reconcile_reuse']);
    }
}
