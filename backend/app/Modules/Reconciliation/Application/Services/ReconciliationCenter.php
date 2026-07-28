<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Application\Services;

class ReconciliationCenter
{
    public function overview(): array
    {
        return [
            'module' => 'Reconciliation',
            'status' => 'placeholder',
            'message' => 'ReconciliationCenter skeleton is ready.',
            'responsibilities' => [
                'channel_statement_intake',
                'payment_refund_withdraw_reconcile',
                'supplementary_replay',
                'financial_reports',
                'analysis_alerts',
            ],
        ];
    }
}
