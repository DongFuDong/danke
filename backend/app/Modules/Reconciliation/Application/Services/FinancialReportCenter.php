<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Application\Services;

class FinancialReportCenter
{
    public function __construct(
        private readonly SnapshotBuilder $snapshotBuilder,
        private readonly FunnelSnapshotBuilder $funnelSnapshotBuilder,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $paymentFacts
     * @param list<array<string, mixed>> $thirdPartyCouponFacts
     * @return array<string, mixed>
     */
    public function dashboard(array $paymentFacts, array $thirdPartyCouponFacts = []): array
    {
        return $this->snapshotBuilder->build($paymentFacts, $thirdPartyCouponFacts);
    }

    /**
     * @param list<array<string, mixed>> $events
     * @return array<string, mixed>
     */
    public function funnel(array $events): array
    {
        return $this->funnelSnapshotBuilder->build($events);
    }
}
