<?php

declare(strict_types=1);

namespace App\Modules\Order\Application\Services;

use App\Modules\Billing\Application\Services\BillingMonetaryBreakdownService;
use App\Shared\Support\LegacyAdminPreviewRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminOrderDetailService
{
    public function __construct(
        private readonly OrderApplicationService $orderApplicationService,
        private readonly BillingMonetaryBreakdownService $billingMonetaryBreakdownService,
        private readonly ?LegacyAdminPreviewRepository $legacyAdminPreviewRepository = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(string $orderNo): array
    {
        if ($this->shouldUseLegacyPreview()) {
            $legacyDetail = $this->legacyPreview()->getOrderDetail($orderNo);

            return $legacyDetail !== []
                ? $legacyDetail
                : ['status' => 'not_found', 'order_no' => $orderNo];
        }

        $result = $this->orderApplicationService->getOrderDetail($orderNo, 'admin');

        if (($result['status'] ?? null) === 'not_found') {
            $unifiedFallback = $this->unifiedNonMainOrderDetail($orderNo);
            if ($unifiedFallback !== null) {
                return $unifiedFallback;
            }

            $legacyDetail = $this->legacyPreview()->getOrderDetail($orderNo);
            if ($legacyDetail !== []) {
                return $legacyDetail;
            }

            return $result;
        }

        /** @var array<string, mixed> $detail */
        $detail = is_array($result['detail'] ?? null) ? $result['detail'] : [];
        $basicInfo = is_array($detail['basic_info'] ?? null) ? $detail['basic_info'] : [];

        $paymentTransactions = $this->paymentTransactions($orderNo);
        $refundTransactions = $this->refundTransactions($orderNo);
        $deviceCommands = $this->deviceCommands($orderNo, $basicInfo);
        $renewalRecords = $this->renewalRecords($orderNo);
        $billingSnapshot = $this->normalizeBillingSnapshot(
            is_array($detail['billing_snapshot'] ?? null) ? $detail['billing_snapshot'] : []
        );
        $operationLogs = $this->normalizeOperationLogs(
            is_array($detail['operation_logs'] ?? null) ? $detail['operation_logs'] : []
        );
        $exceptionRecords = $this->exceptionRecords(
            $orderNo,
            $operationLogs,
            $deviceCommands,
            $refundTransactions
        );

        $detail['basic_info'] = $this->enrichBasicInfo($basicInfo, $paymentTransactions);
        $detail['amount_info'] = $this->amountInfo(
            $detail,
            $paymentTransactions,
            $refundTransactions,
            $renewalRecords,
        );
        $detail['payment_transactions'] = $paymentTransactions;
        $detail['refund_transactions'] = $refundTransactions;
        $detail['device_commands'] = $deviceCommands;
        $detail['billing_snapshot'] = $billingSnapshot;
        $detail['billing_breakdown'] = $this->billingMonetaryBreakdownService->order($orderNo);
        $detail['operation_logs'] = $operationLogs;
        $detail['exception_records'] = $exceptionRecords;
        $detail['available_actions'] = $this->availableActions(
            (string) ($detail['status'] ?? '')
        );
        $detail['refund_records'] = $refundTransactions;
        $detail['device_actions'] = $deviceCommands;
        $detail['renewal_records'] = $renewalRecords;
        $detail['share_visitors'] = is_array($detail['share_visitors'] ?? null)
            ? $detail['share_visitors']
            : [];
        $detail['share_records'] = is_array($detail['share_records'] ?? null)
            ? $detail['share_records']
            : [];
        $detail['linked_context'] = $this->linkedContext($detail, $paymentTransactions, $refundTransactions, $renewalRecords);
        $detail['field_scope_note'] = [
            'admin' => '后台详情字段强调排查链路，补充支付、退款、设备、异常和计费快照。',
            'merchant' => '商户端更强调当前可执行动作、现场状态和门店上下文。',
            'user' => '用户端更强调展示结果、支付状态、预约信息和消费感知。',
        ];

        $result['detail'] = $detail;

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function refundRecords(string $orderNo): array
    {
        $detail = $this->detail($orderNo);

        if (($detail['status'] ?? null) === 'not_found') {
            return $detail;
        }

        return [
            'order_no' => $orderNo,
            'items' => $detail['detail']['refund_transactions'] ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function eventRecords(string $orderNo): array
    {
        $detail = $this->detail($orderNo);

        if (($detail['status'] ?? null) === 'not_found') {
            return $detail;
        }

        return [
            'order_no' => $orderNo,
            'items' => $detail['detail']['event_records'] ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function renewals(string $orderNo): array
    {
        $detail = $this->detail($orderNo);

        if (($detail['status'] ?? null) === 'not_found') {
            return $detail;
        }

        return [
            'order_no' => $orderNo,
            'items' => $detail['detail']['renewal_records'] ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function deviceActions(string $orderNo): array
    {
        $detail = $this->detail($orderNo);

        if (($detail['status'] ?? null) === 'not_found') {
            return $detail;
        }

        return [
            'order_no' => $orderNo,
            'items' => $detail['detail']['device_commands'] ?? [],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function paymentTransactions(string $orderNo): array
    {
        if (! Schema::hasTable('payment_transactions')) {
            return [];
        }

        $callbackCounts = [];
        if (Schema::hasTable('payment_callback_logs')) {
            $callbackCounts = DB::table('payment_callback_logs')
                ->selectRaw('payment_transaction_no, count(*) as aggregate_count')
                ->where('order_no', $orderNo)
                ->whereNotNull('payment_transaction_no')
                ->groupBy('payment_transaction_no')
                ->pluck('aggregate_count', 'payment_transaction_no')
                ->all();
        }

        return DB::table('payment_transactions')
            ->where('order_no', $orderNo)
            ->orderByDesc('id')
            ->get()
            ->map(function (object $row) use ($callbackCounts): array {
                $status = (string) $row->status;
                $channel = $row->channel_code !== null ? (string) $row->channel_code : 'unknown';

                return [
                    'payment_transaction_no' => (string) $row->payment_transaction_no,
                    'payment_order_no' => (string) $row->payment_order_no,
                    'transaction_no' => $row->transaction_no !== null ? (string) $row->transaction_no : null,
                    'out_trade_no' => $row->out_trade_no !== null ? (string) $row->out_trade_no : null,
                    'status' => $status,
                    'status_text' => $this->paymentStatusText($status),
                    'channel' => $channel,
                    'channel_text' => $this->channelText($channel),
                    'currency' => $row->currency !== null ? (string) $row->currency : 'CNY',
                    'requested_amount' => $this->decimal($row->requested_amount ?? '0.00'),
                    'confirmed_amount' => $this->decimal($row->confirmed_amount ?? '0.00'),
                    'summary_amount' => $this->decimal($row->summary_amount ?? '0.00'),
                    'payer_id' => $row->payer_id !== null ? (string) $row->payer_id : null,
                    'pay_scene' => $row->pay_scene !== null ? (string) $row->pay_scene : null,
                    'paid_at' => $this->dateTime($row->paid_at ?? null),
                    'reconciled_at' => $this->dateTime($row->reconciled_at ?? null),
                    'created_at' => $this->dateTime($row->created_at ?? null),
                    'updated_at' => $this->dateTime($row->updated_at ?? null),
                    'callback_log_count' => (int) ($callbackCounts[(string) $row->payment_transaction_no] ?? 0),
                ];
            })
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function refundTransactions(string $orderNo): array
    {
        if (! Schema::hasTable('refund_transactions')) {
            return [];
        }

        $callbackLogs = collect();
        if (Schema::hasTable('payment_callback_logs')) {
            $callbackLogs = DB::table('payment_callback_logs')
                ->select('payment_order_no', 'status')
                ->where('order_no', $orderNo)
                ->where('callback_type', 'refund')
                ->get();
        }

        return DB::table('refund_transactions')
            ->where('order_no', $orderNo)
            ->orderByDesc('id')
            ->get()
            ->map(function (object $row) use ($callbackLogs): array {
                $status = (string) $row->status;
                $channel = $row->channel_code !== null ? (string) $row->channel_code : 'unknown';

                return [
                    'refund_transaction_no' => (string) $row->refund_transaction_no,
                    'refund_no' => (string) $row->refund_no,
                    'payment_order_no' => $row->payment_order_no !== null ? (string) $row->payment_order_no : null,
                    'payment_transaction_no' => $row->payment_transaction_no !== null ? (string) $row->payment_transaction_no : null,
                    'transaction_no' => $row->transaction_no !== null ? (string) $row->transaction_no : null,
                    'out_trade_no' => $row->out_trade_no !== null ? (string) $row->out_trade_no : null,
                    'channel_refund_no' => $row->channel_refund_no !== null ? (string) $row->channel_refund_no : null,
                    'status' => $status,
                    'status_text' => $this->refundStatusText($status),
                    'channel' => $channel,
                    'channel_text' => $this->channelText($channel),
                    'currency' => $row->currency !== null ? (string) $row->currency : 'CNY',
                    'requested_amount' => $this->decimal($row->requested_amount ?? '0.00'),
                    'confirmed_amount' => $this->decimal($row->confirmed_amount ?? '0.00'),
                    'summary_amount' => $this->decimal($row->summary_amount ?? '0.00'),
                    'reason' => $row->reason !== null ? (string) $row->reason : null,
                    'refunded_at' => $this->dateTime($row->refunded_at ?? null),
                    'reconciled_at' => $this->dateTime($row->reconciled_at ?? null),
                    'created_at' => $this->dateTime($row->created_at ?? null),
                    'updated_at' => $this->dateTime($row->updated_at ?? null),
                    'callback_statuses' => $callbackLogs
                        ->where('payment_order_no', $row->payment_order_no)
                        ->pluck('status')
                        ->map(static fn (mixed $item): string => (string) $item)
                        ->values()
                        ->all(),
                ];
            })
            ->all();
    }

    /**
     * @param array<string, mixed> $basicInfo
     * @return list<array<string, mixed>>
     */
    private function deviceCommands(string $orderNo, array $basicInfo): array
    {
        if (! Schema::hasTable('device_commands')) {
            return [];
        }

        $commands = DB::table('device_commands')
            ->where('order_no', $orderNo)
            ->orderByDesc('id')
            ->get();

        if ($commands->isEmpty()) {
            return [];
        }

        $commandNos = $commands
            ->pluck('command_no')
            ->filter(static fn (mixed $value): bool => is_string($value) && $value !== '')
            ->values()
            ->all();

        $logsByCommand = collect();
        if ($commandNos !== [] && Schema::hasTable('device_command_logs')) {
            $logsByCommand = DB::table('device_command_logs')
                ->whereIn('command_no', $commandNos)
                ->orderBy('id')
                ->get()
                ->groupBy('command_no');
        }

        $receiptsByCommand = collect();
        if ($commandNos !== [] && Schema::hasTable('device_receipts')) {
            $receiptsByCommand = DB::table('device_receipts')
                ->whereIn('command_no', $commandNos)
                ->orderByDesc('id')
                ->get()
                ->groupBy('command_no');
        }

        $alertsByCommand = collect();
        if ($commandNos !== [] && Schema::hasTable('device_alerts')) {
            $alertsByCommand = DB::table('device_alerts')
                ->whereIn('command_no', $commandNos)
                ->orderByDesc('id')
                ->get()
                ->groupBy('command_no');
        }

        $devicesById = collect();
        if (Schema::hasTable('devices')) {
            $deviceIds = $commands
                ->pluck('device_id')
                ->filter(static fn (mixed $value): bool => $value !== null)
                ->map(static fn (mixed $value): int => (int) $value)
                ->unique()
                ->values()
                ->all();

            if ($deviceIds !== []) {
                $devicesById = DB::table('devices')
                    ->whereIn('id', $deviceIds)
                    ->get()
                    ->keyBy('id');
            }
        }

        return $commands->map(function (object $row) use ($logsByCommand, $receiptsByCommand, $alertsByCommand, $devicesById, $basicInfo): array {
            $commandNo = (string) $row->command_no;
            $commandLogs = collect($logsByCommand->get($commandNo, []));
            $receipts = collect($receiptsByCommand->get($commandNo, []));
            $alerts = collect($alertsByCommand->get($commandNo, []));
            $device = $devicesById->get((int) ($row->device_id ?? 0));

            return [
                'command_no' => $commandNo,
                'command_type' => (string) $row->command_type,
                'command_type_text' => $this->commandTypeText((string) $row->command_type),
                'gateway_code' => (string) $row->gateway_code,
                'request_source' => (string) $row->request_source,
                'status' => (string) $row->status,
                'status_text' => $this->commandStatusText((string) $row->status),
                'device_id' => $row->device_id !== null ? (int) $row->device_id : null,
                'device_name' => $device !== null ? (string) $device->name : null,
                'device_no' => $device !== null ? (string) $device->device_no : null,
                'room_id' => $row->room_id !== null ? (int) $row->room_id : null,
                'room_name' => $basicInfo['room_name'] ?? null,
                'failure_reason' => $row->failure_reason !== null ? (string) $row->failure_reason : null,
                'created_at' => $this->dateTime($row->created_at ?? null),
                'updated_at' => $this->dateTime($row->updated_at ?? null),
                'logs' => $commandLogs->map(fn (object $log): array => [
                    'log_type' => (string) $log->log_type,
                    'from_status' => $log->from_status !== null ? (string) $log->from_status : null,
                    'to_status' => $log->to_status !== null ? (string) $log->to_status : null,
                    'message' => $log->message !== null ? (string) $log->message : null,
                    'payload' => $this->jsonValue($log->payload_json ?? null),
                    'created_at' => $this->dateTime($log->created_at ?? null),
                ])->values()->all(),
                'receipts' => $receipts->map(fn (object $receipt): array => [
                    'receipt_no' => $receipt->receipt_no !== null ? (string) $receipt->receipt_no : null,
                    'source_type' => (string) $receipt->source_type,
                    'message_id' => $receipt->message_id !== null ? (string) $receipt->message_id : null,
                    'serial' => $receipt->serial !== null ? (string) $receipt->serial : null,
                    'vendor_request_no' => $receipt->vendor_request_no !== null ? (string) $receipt->vendor_request_no : null,
                    'device_sn' => $receipt->device_sn !== null ? (string) $receipt->device_sn : null,
                    'occurred_at' => $this->dateTime($receipt->occurred_at ?? null),
                ])->values()->all(),
                'alerts' => $alerts->map(fn (object $alert): array => [
                    'alert_type' => (string) $alert->alert_type,
                    'alert_level' => (string) $alert->alert_level,
                    'message' => $alert->message !== null ? (string) $alert->message : null,
                    'escalated' => (bool) ($alert->escalated ?? false),
                    'occurred_at' => $this->dateTime($alert->occurred_at ?? null),
                ])->values()->all(),
                'is_exception' => $alerts->isNotEmpty()
                    || in_array((string) $row->status, ['FAILED', 'TIMEOUT', 'ABNORMAL'], true),
            ];
        })->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function renewalRecords(string $orderNo): array
    {
        if (! Schema::hasTable('order_renewals')) {
            return [];
        }

        return DB::table('order_renewals')
            ->where('order_no', $orderNo)
            ->orderByDesc('created_at')
            ->get()
            ->map(function (object $row): array {
                $priceSnapshot = $this->jsonValue($row->price_snapshot ?? null);
                $amounts = [
                    'original_amount' => $this->decimal($row->requested_amount ?? '0.00'),
                    'payable_amount' => $this->decimal($row->requested_amount ?? '0.00'),
                    'paid_amount' => $this->decimal($row->paid_amount ?? '0.00'),
                    'final_amount' => $this->decimal($row->paid_amount ?? $row->requested_amount ?? '0.00'),
                    'summary_amount' => $this->decimal($row->paid_amount ?? $row->requested_amount ?? '0.00'),
                    'currency' => is_array($priceSnapshot) ? ($priceSnapshot['currency'] ?? 'CNY') : 'CNY',
                    'breakdown' => is_array($priceSnapshot) ? $priceSnapshot : [],
                ];

                return [
                    'renewal_no' => (string) $row->renewal_no,
                    'status' => (string) $row->status,
                    'status_text' => $this->renewalStatusText((string) $row->status),
                    'start_at' => is_array($priceSnapshot) ? ($priceSnapshot['start_at'] ?? null) : null,
                    'end_at' => is_array($priceSnapshot) ? ($priceSnapshot['end_at'] ?? null) : null,
                    'duration_minutes' => (int) floor(((int) ($row->duration_seconds ?? 0)) / 60),
                    'requested_amount' => $this->decimal($row->requested_amount ?? '0.00'),
                    'paid_amount' => $this->decimal($row->paid_amount ?? '0.00'),
                    'created_at' => $this->dateTime($row->created_at ?? null),
                    'paid_at' => $this->dateTime($row->paid_at ?? null),
                    'amounts' => $amounts,
                    'meta' => $this->jsonValue($row->meta ?? null),
                ];
            })
            ->all();
    }

    /**
     * @param array<string, mixed> $snapshot
     * @return array<string, mixed>
     */
    private function normalizeBillingSnapshot(array $snapshot): array
    {
        $created = $this->billingSnapshotSummary(
            is_array($snapshot['created'] ?? null) ? $snapshot['created'] : null
        );
        $settlement = $this->billingSnapshotSummary(
            is_array($snapshot['settlement'] ?? null) ? $snapshot['settlement'] : null
        );

        return [
            'current' => is_array($snapshot['current'] ?? null) ? $snapshot['current'] : [],
            'created' => $created,
            'settlement' => $settlement,
            'placeholder' => (bool) ($snapshot['placeholder'] ?? false),
        ];
    }

    /**
     * @param array<string, mixed>|null $snapshot
     * @return array<string, mixed>|null
     */
    private function billingSnapshotSummary(?array $snapshot): ?array
    {
        if ($snapshot === null) {
            return null;
        }

        $lines = $snapshot['price_breakdown']['lines'] ?? [];
        $summary = $snapshot['price_breakdown']['summary'] ?? [];

        return [
            'billing_snapshot_id' => $snapshot['billing_snapshot_id'] ?? null,
            'billing_snapshot_db_id' => $snapshot['billing_snapshot_db_id'] ?? null,
            'snapshot_type' => $snapshot['snapshot_type'] ?? null,
            'scenario' => $snapshot['scenario'] ?? null,
            'order_no' => $snapshot['order_no'] ?? null,
            'renewal_no' => $snapshot['renewal_no'] ?? null,
            'quote_token' => $snapshot['quote_token'] ?? null,
            'version_fingerprint' => $snapshot['version_fingerprint'] ?? null,
            'committed' => (bool) ($snapshot['committed'] ?? false),
            'captured_at' => $snapshot['captured_at'] ?? null,
            'line_count' => is_array($lines) ? count($lines) : 0,
            'summary' => is_array($summary) ? $summary : [],
        ];
    }

    /**
     * @param array<string, mixed> $detail
     * @param list<array<string, mixed>> $paymentTransactions
     * @param list<array<string, mixed>> $refundTransactions
     * @return array<string, mixed>
     */
    private function amountInfo(array $detail, array $paymentTransactions, array $refundTransactions, array $renewalRecords): array
    {
        $current = is_array($detail['billing_snapshot']['current'] ?? null)
            ? $detail['billing_snapshot']['current']
            : [];
        $latestPayment = $paymentTransactions[0] ?? [];
        $renewalPaidAmount = number_format(
            collect($renewalRecords)->sum(static fn (array $item): float => (float) ($item['paid_amount'] ?? '0.00')),
            2,
            '.',
            ''
        );

        $refundAmount = number_format(
            collect($refundTransactions)->sum(function (array $item): float {
                $confirmed = (float) ($item['confirmed_amount'] ?? '0.00');

                if ($confirmed > 0) {
                    return $confirmed;
                }

                return (float) ($item['requested_amount'] ?? '0.00');
            }),
            2,
            '.',
            ''
        );

        return array_merge($current, [
            'paid_amount' => $latestPayment['confirmed_amount'] ?? ($current['paid_amount'] ?? '0.00'),
            'refund_amount' => $refundAmount,
            'order_amount' => $current['final_amount'] ?? $current['payable_amount'] ?? '0.00',
            'renewal_paid_amount' => $renewalPaidAmount,
        ]);
    }

    /**
     * @param array<string, mixed> $basicInfo
     * @param list<array<string, mixed>> $paymentTransactions
     * @return array<string, mixed>
     */
    private function enrichBasicInfo(array $basicInfo, array $paymentTransactions): array
    {
        $displayName = $basicInfo['user_display_name'] ?? null;

        if (! is_string($displayName) || $displayName === '') {
            $payerId = $paymentTransactions[0]['payer_id'] ?? null;
            $memberId = $basicInfo['member_id'] ?? null;
            $displayName = is_string($payerId) && $payerId !== ''
                ? $payerId
                : ($memberId !== null ? 'Member #' . (string) $memberId : null);
        }

        $basicInfo['user_display_name'] = $displayName;

        return $basicInfo;
    }

    /**
     * @param list<array<string, mixed>> $operationLogs
     * @param list<array<string, mixed>> $deviceCommands
     * @param list<array<string, mixed>> $refundTransactions
     * @return array<string, mixed>
     */
    private function exceptionRecords(
        string $orderNo,
        array $operationLogs,
        array $deviceCommands,
        array $refundTransactions,
    ): array {
        $manualMarks = collect($operationLogs)
            ->where('operation_type', 'mark_exception_admin')
            ->map(function (array $item): array {
                return [
                    'source' => 'manual_mark',
                    'tag' => $item['payload']['tag'] ?? null,
                    'reason' => $item['payload']['reason'] ?? null,
                    'note' => $item['payload']['note'] ?? null,
                    'operator_type' => $item['operator_type'] ?? null,
                    'operator_id' => $item['operator_id'] ?? null,
                    'occurred_at' => $item['occurred_at'] ?? null,
                    'payload' => $item['payload'] ?? null,
                ];
            })
            ->values();

        $billingAnomalies = collect();
        if (Schema::hasTable('billing_anomaly_records')) {
            $billingAnomalies = DB::table('billing_anomaly_records')
                ->where('order_no', $orderNo)
                ->orderByDesc('id')
                ->get()
                ->map(fn (object $row): array => [
                    'source' => 'billing_anomaly',
                    'anomaly_no' => (string) $row->anomaly_no,
                    'anomaly_type' => (string) $row->anomaly_type,
                    'status' => (string) $row->status,
                    'detected_at' => $this->dateTime($row->detected_at ?? null),
                    'mismatch_payload' => $this->jsonValue($row->mismatch_payload ?? null),
                    'meta' => $this->jsonValue($row->meta ?? null),
                ]);
        }

        $deviceExceptions = collect($deviceCommands)
            ->filter(static fn (array $item): bool => (bool) ($item['is_exception'] ?? false))
            ->map(fn (array $item): array => [
                'source' => 'device_exception',
                'command_no' => $item['command_no'] ?? null,
                'command_type' => $item['command_type'] ?? null,
                'status' => $item['status'] ?? null,
                'message' => $item['failure_reason'] ?? null,
                'alerts' => $item['alerts'] ?? [],
                'occurred_at' => $item['updated_at'] ?? ($item['created_at'] ?? null),
            ])
            ->values();

        $refundExceptions = collect($refundTransactions)
            ->filter(function (array $item): bool {
                $status = (string) ($item['status'] ?? '');
                return in_array($status, ['FAILED', 'ABNORMAL', 'CANCELLED'], true)
                    || in_array('FAILED', $item['callback_statuses'] ?? [], true);
            })
            ->map(fn (array $item): array => [
                'source' => 'refund_exception',
                'refund_transaction_no' => $item['refund_transaction_no'] ?? null,
                'refund_no' => $item['refund_no'] ?? null,
                'status' => $item['status'] ?? null,
                'reason' => $item['reason'] ?? null,
                'callback_statuses' => $item['callback_statuses'] ?? [],
                'occurred_at' => $item['updated_at'] ?? ($item['created_at'] ?? null),
            ])
            ->values();

        return [
            'manual_marks' => $manualMarks->all(),
            'billing_anomalies' => $billingAnomalies->values()->all(),
            'device_exceptions' => $deviceExceptions->all(),
            'refund_exceptions' => $refundExceptions->all(),
            'items' => collect()
                ->merge($manualMarks)
                ->merge($billingAnomalies)
                ->merge($deviceExceptions)
                ->merge($refundExceptions)
                ->sortByDesc(static fn (array $item): string => (string) ($item['occurred_at'] ?? $item['detected_at'] ?? ''))
                ->values()
                ->all(),
        ];
    }

    /**
     * @param list<array<string, mixed>> $logs
     * @return list<array<string, mixed>>
     */
    private function normalizeOperationLogs(array $logs): array
    {
        return array_map(function (array $log): array {
            $log['operation_title'] = $this->operationTitle((string) ($log['operation_type'] ?? ''));

            return $log;
        }, $logs);
    }

    /**
     * @return list<string>
     */
    private function availableActions(string $status): array
    {
        $actions = ['mark_exception'];

        if (in_array($status, ['PAID', 'WAIT_USE', 'IN_USE', 'WAIT_FINAL_PAYMENT', 'COMPLETING', 'COMPLETED', 'REFUNDING'], true)) {
            $actions[] = 'apply_refund';
        }

        if (in_array($status, ['IN_USE', 'WAIT_FINAL_PAYMENT', 'COMPLETING', 'COMPLETED'], true)) {
            $actions[] = 'view_renewals';
        }

        return $actions;
    }

    /**
     * @param list<array<string, mixed>> $paymentTransactions
     * @param list<array<string, mixed>> $refundTransactions
     * @param list<array<string, mixed>> $renewalRecords
     * @return array<string, mixed>
     */
    private function linkedContext(array $detail, array $paymentTransactions, array $refundTransactions, array $renewalRecords): array
    {
        $basicInfo = is_array($detail['basic_info'] ?? null) ? $detail['basic_info'] : [];

        return [
            'reservation_no' => $basicInfo['reservation_no'] ?? null,
            'booking_lock_no' => $basicInfo['booking_lock_no'] ?? null,
            'source_no' => $basicInfo['source_no'] ?? null,
            'payment_order_no' => $paymentTransactions[0]['payment_order_no'] ?? null,
            'payment_transaction_no' => $paymentTransactions[0]['payment_transaction_no'] ?? null,
            'refund_no' => $refundTransactions[0]['refund_no'] ?? null,
            'refund_transaction_no' => $refundTransactions[0]['refund_transaction_no'] ?? null,
            'latest_renewal_no' => $renewalRecords[0]['renewal_no'] ?? null,
            'renewal_count' => count($renewalRecords),
            'device_command_count' => count($detail['device_commands'] ?? []),
        ];
    }

    private function renewalStatusText(string $status): string
    {
        return match (strtolower($status)) {
            'paid' => 'Paid',
            'pending' => 'Pending',
            'failed' => 'Failed',
            'cancelled' => 'Cancelled',
            default => ucfirst(str_replace('_', ' ', strtolower($status))),
        };
    }

    private function paymentStatusText(string $status): string
    {
        return match ($status) {
            'SUCCEEDED' => 'Paid',
            'PENDING' => 'Pending',
            'FAILED' => 'Failed',
            default => ucfirst(strtolower(str_replace('_', ' ', $status))),
        };
    }

    private function refundStatusText(string $status): string
    {
        return match ($status) {
            'SUCCEEDED' => 'Refunded',
            'PENDING' => 'Pending',
            'FAILED' => 'Failed',
            default => ucfirst(strtolower(str_replace('_', ' ', $status))),
        };
    }

    private function channelText(string $channel): string
    {
        return match ($channel) {
            'wechat' => 'WeChat Pay',
            'fuyou' => 'Fuyou',
            'huifu' => 'Huifu',
            'balance' => 'Balance',
            'cash' => 'Cash',
            default => ucfirst($channel),
        };
    }

    private function commandTypeText(string $type): string
    {
        return match ($type) {
            'open_door' => 'Open Door',
            'close_door' => 'Close Door',
            'extend_session' => 'Extend Session',
            default => ucfirst(str_replace('_', ' ', $type)),
        };
    }

    private function commandStatusText(string $status): string
    {
        return match ($status) {
            'SUCCEEDED' => 'Succeeded',
            'PENDING' => 'Pending',
            'FAILED' => 'Failed',
            'TIMEOUT' => 'Timeout',
            default => ucfirst(strtolower(str_replace('_', ' ', $status))),
        };
    }

    private function operationTitle(string $type): string
    {
        return match ($type) {
            'create_booking_order' => 'Create Order',
            'complete_order' => 'Complete Order',
            'cancel_order' => 'Cancel Order',
            'request_refund_admin' => 'Admin Refund Request',
            'mark_exception_admin' => 'Mark Exception',
            default => ucfirst(str_replace('_', ' ', $type)),
        };
    }

    private function decimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function dateTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    private function jsonValue(mixed $value): mixed
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
        }

        return $value;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function unifiedNonMainOrderDetail(string $orderNo): ?array
    {
        $benefitDetail = $this->benefitOrderDetail($orderNo);
        if ($benefitDetail !== null) {
            return $benefitDetail;
        }

        $rechargeDetail = $this->rechargeOrderDetail($orderNo);
        if ($rechargeDetail !== null) {
            return $rechargeDetail;
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function benefitOrderDetail(string $orderNo): ?array
    {
        if (! Schema::hasTable('benefit_orders')) {
            return null;
        }

        $row = DB::table('benefit_orders')
            ->leftJoin('stores', 'stores.id', '=', 'benefit_orders.store_id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'stores.franchisee_id')
            ->leftJoin('benefit_templates', 'benefit_templates.id', '=', 'benefit_orders.template_id')
            ->where('benefit_orders.benefit_order_no', $orderNo)
            ->select([
                'benefit_orders.*',
                'stores.name as store_name',
                'franchisees.name as franchisee_name',
                'benefit_templates.name as template_name',
            ])
            ->first();

        if ($row === null) {
            return null;
        }

        $payments = $this->paymentTransactionsByRefs(
            $row->payment_order_no !== null ? (string) $row->payment_order_no : null,
            $row->payment_transaction_no !== null ? (string) $row->payment_transaction_no : null,
        );
        $refunds = $this->refundTransactionsByPaymentRefs($payments);
        $payment = $payments[0] ?? [];
        $refund = $refunds[0] ?? [];
        $meta = $this->jsonValue($row->metadata ?? null);
        $orderType = (($row->third_channel_type ?? null) !== null || (string) ($row->benefit_type ?? '') === 'third_party_coupon')
            ? 'third_party_coupon_order'
            : 'benefit_order';
        $amount = $this->detailAmountFromMeta($meta, $payment['confirmed_amount'] ?? null, $payment['requested_amount'] ?? null);

        return [
            'status' => 'ready',
            'order_no' => $orderNo,
            'detail' => [
                'order_no' => $orderNo,
                'order_type' => $orderType,
                'status' => (string) $row->status,
                'status_text' => $this->benefitOrderStatusText((string) $row->status),
                'basic_info' => [
                    'order_type' => $orderType,
                    'user_display_name' => $this->detailDisplayName($meta, $payment['payer_id'] ?? null, $row->user_id ?? null),
                    'member_id' => $row->user_id !== null ? (int) $row->user_id : null,
                    'franchisee_id' => $row->franchisee_id !== null ? (int) $row->franchisee_id : null,
                    'franchisee_name' => $row->franchisee_name !== null ? (string) $row->franchisee_name : null,
                    'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                    'store_name' => $row->store_name !== null ? (string) $row->store_name : null,
                    'room_id' => null,
                    'room_name' => $row->template_name !== null ? (string) $row->template_name : '卡券',
                    'source_channel' => $row->source_channel !== null ? (string) $row->source_channel : null,
                    'source_no' => $row->source_no !== null ? (string) $row->source_no : null,
                    'paid_at' => $this->dateTime($row->paid_at ?? null),
                    'completed_at' => $this->dateTime($row->updated_at ?? null),
                    'benefit_type' => $row->benefit_type !== null ? (string) $row->benefit_type : null,
                    'third_channel_type' => $row->third_channel_type !== null ? (string) $row->third_channel_type : null,
                    'third_voucher_code' => $row->third_voucher_code !== null ? (string) $row->third_voucher_code : null,
                ],
                'amount_info' => [
                    'original_amount' => $amount,
                    'payable_amount' => $amount,
                    'final_amount' => $amount,
                    'order_amount' => $amount,
                    'paid_amount' => $payment['confirmed_amount'] ?? $amount,
                    'refund_amount' => $refund['confirmed_amount'] ?? $refund['requested_amount'] ?? '0.00',
                    'renewal_paid_amount' => '0.00',
                    'channel_paid_amount' => $payment['confirmed_amount'] ?? $amount,
                    'summary_amount' => $payment['confirmed_amount'] ?? $amount,
                    'currency' => 'CNY',
                ],
                'items' => [],
                'state_timeline' => [],
                'status_timeline' => [[
                    'key' => 'created',
                    'title' => '创建订单',
                    'status' => (string) $row->status,
                    'status_text' => $this->benefitOrderStatusText((string) $row->status),
                    'occurred_at' => $this->dateTime($row->created_at ?? null),
                ]],
                'renewal_records' => [],
                'refund_records' => $refunds,
                'event_records' => [],
                'device_actions' => [],
                'share_visitors' => [],
                'share_records' => [],
                'linked_context' => [
                    'source_no' => $row->source_no !== null ? (string) $row->source_no : null,
                    'payment_order_no' => $row->payment_order_no !== null ? (string) $row->payment_order_no : null,
                    'payment_transaction_no' => $row->payment_transaction_no !== null ? (string) $row->payment_transaction_no : null,
                    'refund_no' => $refund['refund_no'] ?? null,
                    'refund_transaction_no' => $refund['refund_transaction_no'] ?? null,
                    'device_command_count' => 0,
                    'renewal_count' => 0,
                ],
                'field_scope_note' => [
                    'admin' => '后台展示统一订单视图中的卡券购买订单。',
                    'merchant' => '商户端可关注卡券销售及核销关联信息。',
                    'user' => '用户端可查看卡券购买结果与支付信息。',
                ],
                'payment_transactions' => $payments,
                'refund_transactions' => $refunds,
                'device_commands' => [],
                'billing_snapshot' => [
                    'current' => [],
                    'created' => null,
                    'settlement' => null,
                    'placeholder' => true,
                ],
                'billing_breakdown' => null,
                'operation_logs' => [],
                'exception_records' => [
                    'manual_marks' => [],
                    'billing_anomalies' => [],
                    'device_exceptions' => [],
                    'refund_exceptions' => [],
                    'items' => [],
                ],
                'available_actions' => in_array((string) $row->status, ['paid', 'completed'], true)
                    ? ['mark_exception', 'apply_refund']
                    : ['mark_exception'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function rechargeOrderDetail(string $orderNo): ?array
    {
        if (! Schema::hasTable('recharge_orders')) {
            return null;
        }

        $row = DB::table('recharge_orders')
            ->leftJoin('stores', 'stores.id', '=', 'recharge_orders.store_id')
            ->leftJoin('franchisees', 'franchisees.id', '=', 'stores.franchisee_id')
            ->where('recharge_orders.recharge_order_no', $orderNo)
            ->select([
                'recharge_orders.*',
                'stores.name as store_name',
                'franchisees.name as franchisee_name',
            ])
            ->first();

        if ($row === null) {
            return null;
        }

        $payments = $this->paymentTransactionsByRefs(
            $row->payment_order_no !== null ? (string) $row->payment_order_no : null,
            $row->payment_transaction_no !== null ? (string) $row->payment_transaction_no : null,
        );
        $refunds = $this->refundTransactionsByPaymentRefs($payments);
        $payment = $payments[0] ?? [];
        $refund = $refunds[0] ?? [];
        $amount = $this->decimal($row->payable_amount ?? '0.00');

        return [
            'status' => 'ready',
            'order_no' => $orderNo,
            'detail' => [
                'order_no' => $orderNo,
                'order_type' => 'recharge_order',
                'status' => (string) $row->status,
                'status_text' => $this->rechargeOrderStatusText((string) $row->status),
                'basic_info' => [
                    'order_type' => 'recharge_order',
                    'user_display_name' => $this->detailDisplayName(null, $payment['payer_id'] ?? null, $row->user_id ?? null),
                    'member_id' => $row->user_id !== null ? (int) $row->user_id : null,
                    'franchisee_id' => $row->franchisee_id !== null ? (int) $row->franchisee_id : null,
                    'franchisee_name' => $row->franchisee_name !== null ? (string) $row->franchisee_name : null,
                    'store_id' => $row->store_id !== null ? (int) $row->store_id : null,
                    'store_name' => $row->store_name !== null ? (string) $row->store_name : null,
                    'room_id' => null,
                    'room_name' => '充值',
                    'source_channel' => 'recharge',
                    'source_no' => $row->recharge_order_no !== null ? (string) $row->recharge_order_no : null,
                    'paid_at' => $this->dateTime($row->paid_at ?? null),
                    'completed_at' => $this->dateTime($row->updated_at ?? null),
                ],
                'amount_info' => [
                    'original_amount' => $amount,
                    'payable_amount' => $amount,
                    'final_amount' => $amount,
                    'order_amount' => $amount,
                    'paid_amount' => $payment['confirmed_amount'] ?? $amount,
                    'refund_amount' => $refund['confirmed_amount'] ?? $refund['requested_amount'] ?? '0.00',
                    'renewal_paid_amount' => '0.00',
                    'channel_paid_amount' => $payment['confirmed_amount'] ?? $amount,
                    'summary_amount' => $payment['confirmed_amount'] ?? $amount,
                    'currency' => 'CNY',
                    'wallet_principal_amount' => $this->decimal($row->pay_amount ?? '0.00'),
                    'wallet_gift_amount' => $this->decimal($row->gift_amount ?? '0.00'),
                ],
                'items' => [],
                'state_timeline' => [],
                'status_timeline' => [[
                    'key' => 'created',
                    'title' => '创建充值订单',
                    'status' => (string) $row->status,
                    'status_text' => $this->rechargeOrderStatusText((string) $row->status),
                    'occurred_at' => $this->dateTime($row->created_at ?? null),
                ]],
                'renewal_records' => [],
                'refund_records' => $refunds,
                'event_records' => [],
                'device_actions' => [],
                'share_visitors' => [],
                'share_records' => [],
                'linked_context' => [
                    'source_no' => $row->recharge_order_no !== null ? (string) $row->recharge_order_no : null,
                    'payment_order_no' => $row->payment_order_no !== null ? (string) $row->payment_order_no : null,
                    'payment_transaction_no' => $row->payment_transaction_no !== null ? (string) $row->payment_transaction_no : null,
                    'refund_no' => $refund['refund_no'] ?? null,
                    'refund_transaction_no' => $refund['refund_transaction_no'] ?? null,
                    'device_command_count' => 0,
                    'renewal_count' => 0,
                ],
                'field_scope_note' => [
                    'admin' => '后台展示统一订单视图中的充值订单。',
                    'merchant' => '商户端可关注充值销售及到账金额。',
                    'user' => '用户端可查看充值支付结果与到账金额。',
                ],
                'payment_transactions' => $payments,
                'refund_transactions' => $refunds,
                'device_commands' => [],
                'billing_snapshot' => [
                    'current' => [],
                    'created' => null,
                    'settlement' => null,
                    'placeholder' => true,
                ],
                'billing_breakdown' => null,
                'operation_logs' => [],
                'exception_records' => [
                    'manual_marks' => [],
                    'billing_anomalies' => [],
                    'device_exceptions' => [],
                    'refund_exceptions' => [],
                    'items' => [],
                ],
                'available_actions' => in_array((string) $row->status, ['paid', 'refunded'], true)
                    ? ['mark_exception', 'apply_refund']
                    : ['mark_exception'],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function paymentTransactionsByRefs(?string $paymentOrderNo, ?string $paymentTransactionNo): array
    {
        if (! Schema::hasTable('payment_transactions') || ($paymentOrderNo === null && $paymentTransactionNo === null)) {
            return [];
        }

        return DB::table('payment_transactions')
            ->when($paymentOrderNo !== null, fn ($query) => $query->where('payment_order_no', $paymentOrderNo))
            ->when($paymentTransactionNo !== null, fn ($query) => $query->orWhere('payment_transaction_no', $paymentTransactionNo))
            ->orderByDesc('id')
            ->get()
            ->map(function (object $row): array {
                $status = (string) $row->status;
                $channel = $row->channel_code !== null ? (string) $row->channel_code : 'unknown';

                return [
                    'payment_transaction_no' => (string) $row->payment_transaction_no,
                    'payment_order_no' => (string) $row->payment_order_no,
                    'transaction_no' => $row->transaction_no !== null ? (string) $row->transaction_no : null,
                    'out_trade_no' => $row->out_trade_no !== null ? (string) $row->out_trade_no : null,
                    'status' => $status,
                    'status_text' => $this->paymentStatusText($status),
                    'channel' => $channel,
                    'channel_text' => $this->channelText($channel),
                    'currency' => $row->currency !== null ? (string) $row->currency : 'CNY',
                    'requested_amount' => $this->decimal($row->requested_amount ?? '0.00'),
                    'confirmed_amount' => $this->decimal($row->confirmed_amount ?? '0.00'),
                    'summary_amount' => $this->decimal($row->summary_amount ?? '0.00'),
                    'payer_id' => $row->payer_id !== null ? (string) $row->payer_id : null,
                    'pay_scene' => $row->pay_scene !== null ? (string) $row->pay_scene : null,
                    'paid_at' => $this->dateTime($row->paid_at ?? null),
                    'reconciled_at' => $this->dateTime($row->reconciled_at ?? null),
                    'created_at' => $this->dateTime($row->created_at ?? null),
                    'updated_at' => $this->dateTime($row->updated_at ?? null),
                    'callback_log_count' => 0,
                ];
            })
            ->all();
    }

    /**
     * @param list<array<string, mixed>> $payments
     * @return list<array<string, mixed>>
     */
    private function refundTransactionsByPaymentRefs(array $payments): array
    {
        if (! Schema::hasTable('refund_transactions') || $payments === []) {
            return [];
        }

        $paymentOrderNos = collect($payments)
            ->pluck('payment_order_no')
            ->filter(static fn (mixed $value): bool => is_string($value) && $value !== '')
            ->values()
            ->all();
        $paymentTransactionNos = collect($payments)
            ->pluck('payment_transaction_no')
            ->filter(static fn (mixed $value): bool => is_string($value) && $value !== '')
            ->values()
            ->all();

        return DB::table('refund_transactions')
            ->where(function ($query) use ($paymentOrderNos, $paymentTransactionNos): void {
                if ($paymentOrderNos !== []) {
                    $query->whereIn('payment_order_no', $paymentOrderNos);
                }
                if ($paymentTransactionNos !== []) {
                    $query->orWhereIn('payment_transaction_no', $paymentTransactionNos);
                }
            })
            ->orderByDesc('id')
            ->get()
            ->map(function (object $row): array {
                $status = (string) $row->status;
                $channel = $row->channel_code !== null ? (string) $row->channel_code : 'unknown';

                return [
                    'refund_transaction_no' => (string) $row->refund_transaction_no,
                    'refund_no' => (string) $row->refund_no,
                    'payment_order_no' => $row->payment_order_no !== null ? (string) $row->payment_order_no : null,
                    'payment_transaction_no' => $row->payment_transaction_no !== null ? (string) $row->payment_transaction_no : null,
                    'transaction_no' => $row->transaction_no !== null ? (string) $row->transaction_no : null,
                    'out_trade_no' => $row->out_trade_no !== null ? (string) $row->out_trade_no : null,
                    'channel_refund_no' => $row->channel_refund_no !== null ? (string) $row->channel_refund_no : null,
                    'status' => $status,
                    'status_text' => $this->refundStatusText($status),
                    'channel' => $channel,
                    'channel_text' => $this->channelText($channel),
                    'requested_amount' => $this->decimal($row->requested_amount ?? '0.00'),
                    'confirmed_amount' => $this->decimal($row->confirmed_amount ?? '0.00'),
                    'summary_amount' => $this->decimal($row->summary_amount ?? '0.00'),
                    'reason' => $row->reason !== null ? (string) $row->reason : null,
                    'refunded_at' => $this->dateTime($row->refunded_at ?? null),
                    'reconciled_at' => $this->dateTime($row->reconciled_at ?? null),
                    'created_at' => $this->dateTime($row->created_at ?? null),
                    'updated_at' => $this->dateTime($row->updated_at ?? null),
                    'callback_statuses' => [],
                ];
            })
            ->all();
    }

    private function detailAmountFromMeta(mixed $meta, mixed ...$fallbacks): string
    {
        $decoded = is_array($meta) ? $meta : $this->jsonValue($meta);
        if (is_array($decoded)) {
            foreach (['payable_amount', 'paid_amount', 'amount', 'order_amount', 'final_amount'] as $key) {
                if (isset($decoded[$key]) && is_numeric($decoded[$key])) {
                    return $this->decimal($decoded[$key]);
                }
            }
        }

        foreach ($fallbacks as $fallback) {
            if ($fallback !== null && $fallback !== '') {
                return $this->decimal($fallback);
            }
        }

        return '0.00';
    }

    private function detailDisplayName(mixed $meta, mixed $payerId, mixed $memberId): string
    {
        $decoded = is_array($meta) ? $meta : $this->jsonValue($meta);
        if (is_array($decoded)) {
            foreach (['user_display_name', 'member_name', 'nickname', 'nick_name'] as $key) {
                if (isset($decoded[$key]) && is_string($decoded[$key]) && trim($decoded[$key]) !== '') {
                    return trim($decoded[$key]);
                }
            }
        }

        if (is_string($payerId) && trim($payerId) !== '') {
            return trim($payerId);
        }

        if ($memberId !== null && $memberId !== '') {
            return 'Member #' . (string) $memberId;
        }

        return 'Guest';
    }

    private function benefitOrderStatusText(string $status): string
    {
        return [
            'draft' => '草稿',
            'pending' => '待处理',
            'wait_pay' => '待支付',
            'paid' => '已支付',
            'completed' => '已完成',
            'cancelled' => '已取消',
            'failed' => '失败',
        ][$status] ?? $status;
    }

    private function rechargeOrderStatusText(string $status): string
    {
        return [
            'wait_pay' => '待支付',
            'paid' => '已支付',
            'cancelled' => '已取消',
            'closed' => '已关闭',
            'refunded' => '已退款',
            'failed' => '失败',
        ][$status] ?? $status;
    }

    private function shouldUseLegacyPreview(): bool
    {
        return $this->legacyPreview()->hasLegacyOrderData()
            && (! Schema::hasTable('orders') || DB::table('orders')->count() === 0);
    }

    private function legacyPreview(): LegacyAdminPreviewRepository
    {
        return $this->legacyAdminPreviewRepository ?? app(LegacyAdminPreviewRepository::class);
    }
}
