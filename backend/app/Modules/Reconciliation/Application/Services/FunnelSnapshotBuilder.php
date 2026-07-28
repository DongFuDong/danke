<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Application\Services;

class FunnelSnapshotBuilder
{
    /**
     * @param list<array<string, mixed>> $events
     * @return array<string, mixed>
     */
    public function build(array $events): array
    {
        $stages = [
            'order_created' => 0,
            'payment_started' => 0,
            'payment_succeeded' => 0,
            'benefit_granted' => 0,
        ];

        foreach ($events as $event) {
            $stage = (string) ($event['stage'] ?? '');
            if (array_key_exists($stage, $stages)) {
                $stages[$stage]++;
            }
        }

        return [
            'snapshot_type' => 'payment_funnel',
            'stages' => $stages,
        ];
    }
}
