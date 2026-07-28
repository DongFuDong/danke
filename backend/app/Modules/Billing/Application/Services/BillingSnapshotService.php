<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Services;

use App\Modules\Billing\Domain\DTO\PriceBreakdownDTO;
use App\Modules\Billing\Domain\Objects\BillingBreakdownItem;
use App\Modules\Billing\Infrastructure\Models\BillingDetailModel;
use App\Modules\Billing\Infrastructure\Models\BillingRuleModel;
use DateTimeImmutable;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;

class BillingSnapshotService
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $snapshots = [];

    /**
     * @param array<string, mixed> $billingResult
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function capturePreviewSnapshot(
        string $scenario,
        array $billingResult,
        array $payload = [],
        ?string $versionFingerprint = null,
        ?string $quoteToken = null,
        ?string $snapshotType = 'preview',
        ?string $orderNo = null,
        ?string $parentOrderNo = null,
        ?string $renewalNo = null,
    ): array {
        $snapshotId = 'BS-' . strtoupper(substr(hash('sha1', $scenario . '|' . ($quoteToken ?? uniqid('', true))), 0, 16));
        $priceBreakdown = new PriceBreakdownDTO(
            lines: array_values((array) ($billingResult['breakdown'] ?? [])),
            summary: [
                'final_amount' => (string) ($billingResult['final_amount'] ?? '0.00'),
                'original_amount' => (string) ($billingResult['original_amount'] ?? '0.00'),
                'payable_amount' => (string) ($billingResult['payable_amount'] ?? '0.00'),
                'rule_scope' => $billingResult['matched_rule_scope'] ?? null,
                'rule_no' => $billingResult['matched_rule_no'] ?? null,
            ],
        );

        $snapshot = [
            'billing_snapshot_id' => $snapshotId,
            'scenario' => $scenario,
            'snapshot_type' => $snapshotType,
            'quote_token' => $quoteToken,
            'version_fingerprint' => $versionFingerprint,
            'order_no' => $orderNo,
            'parent_order_no' => $parentOrderNo,
            'renewal_no' => $renewalNo,
            'billing_result' => $billingResult,
            'price_breakdown' => $priceBreakdown->toArray(),
            'payload' => $payload,
            'committed' => true,
            'captured_at' => date('c'),
        ];

        if ($this->usesDatabase()) {
            $snapshot = $this->persistSnapshot($snapshot);
        }

        $this->snapshots[$snapshotId] = $snapshot;

        return $snapshot;
    }

    /**
     * @return array<string, mixed>
     */
    public function find(string $snapshotId): array
    {
        if ($this->usesDatabase()) {
            $fromDatabase = $this->findFromDatabase($snapshotId);
            if ($fromDatabase !== null) {
                return $fromDatabase;
            }
        }

        return $this->snapshots[$snapshotId] ?? [
            'billing_snapshot_id' => $snapshotId,
            'status' => 'placeholder',
            'message' => 'Billing snapshot lookup skeleton ready.',
        ];
    }

    public function captureSettlementSnapshot(
        string $scenario,
        array $billingResult,
        string $orderNo,
        array $payload = [],
        ?string $versionFingerprint = null,
        ?string $sourceQuoteToken = null,
    ): array {
        return $this->capturePreviewSnapshot(
            scenario: $scenario,
            billingResult: $billingResult,
            payload: $payload,
            versionFingerprint: $versionFingerprint,
            quoteToken: $sourceQuoteToken,
            snapshotType: 'settlement',
            orderNo: $orderNo,
        );
    }

    /**
     * @param array<string, mixed> $snapshot
     * @return array<string, mixed>
     */
    private function persistSnapshot(array $snapshot): array
    {
        return DB::transaction(function () use ($snapshot): array {
            $existingId = DB::table('billing_snapshots')
                ->where('billing_snapshot_no', $snapshot['billing_snapshot_id'])
                ->value('id');

            $payload = [
                'scenario' => $snapshot['scenario'],
                'snapshot_type' => $snapshot['snapshot_type'] ?? 'preview',
                'quote_token' => $snapshot['quote_token'],
                'version_fingerprint' => $snapshot['version_fingerprint'],
                'order_no' => $snapshot['order_no'],
                'parent_order_no' => $snapshot['parent_order_no'],
                'renewal_no' => $snapshot['renewal_no'],
                'request_payload' => json_encode($snapshot['payload'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'billing_result' => json_encode($snapshot['billing_result'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'price_breakdown' => json_encode($snapshot['price_breakdown'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'legacy_snapshot_payload' => null,
                'quote_expires_at' => $snapshot['quote_token'] !== null ? now()->addMinutes(5) : null,
                'committed_at' => now(),
                'updated_at' => now(),
            ];

            if ($existingId === null) {
                $snapshotDbId = DB::table('billing_snapshots')->insertGetId($payload + [
                    'billing_snapshot_no' => $snapshot['billing_snapshot_id'],
                    'created_at' => now(),
                ]);
            } else {
                DB::table('billing_snapshots')
                    ->where('id', $existingId)
                    ->update($payload);
                $snapshotDbId = (int) $existingId;
            }

            DB::table('billing_details')
                ->where('billing_snapshot_id', $snapshot['billing_snapshot_id'])
                ->delete();

            foreach (array_values((array) ($snapshot['price_breakdown']['lines'] ?? [])) as $index => $line) {
                DB::table('billing_details')->insert([
                    'billing_snapshot_id' => $snapshot['billing_snapshot_id'],
                    'detail_type' => (string) ($line['metadata']['detail_type'] ?? $this->inferDetailType($line)),
                    'code' => (string) ($line['code'] ?? 'detail'),
                    'label' => (string) ($line['label'] ?? 'Detail'),
                    'amount' => number_format((float) ($line['amount'] ?? 0), 2, '.', ''),
                    'duration_seconds' => (int) ($line['duration_seconds'] ?? 0),
                    'start_at' => $this->normalizeTimestamp($line['start_at'] ?? null),
                    'end_at' => $this->normalizeTimestamp($line['end_at'] ?? null),
                    'sort_order' => $index,
                    'detail_payload' => json_encode($line, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $snapshot['billing_snapshot_db_id'] = $snapshotDbId;

            return $snapshot;
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findFromDatabase(string $snapshotId): ?array
    {
        $row = DB::table('billing_snapshots')
            ->where('billing_snapshot_no', $snapshotId)
            ->first();

        if ($row === null) {
            return null;
        }

        $details = BillingDetailModel::query()
            ->where('billing_snapshot_id', $snapshotId)
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (BillingDetailModel $detail): array => $detail->detail_payload ?? [
                'code' => $detail->code,
                'label' => $detail->label,
                'amount' => number_format((float) $detail->amount, 2, '.', ''),
                'duration_seconds' => $detail->duration_seconds,
                'start_at' => $detail->start_at?->format(DATE_ATOM),
                'end_at' => $detail->end_at?->format(DATE_ATOM),
                'metadata' => [],
            ])
            ->all();

        return [
            'billing_snapshot_db_id' => (int) $row->id,
            'billing_snapshot_id' => (string) $row->billing_snapshot_no,
            'scenario' => (string) $row->scenario,
            'snapshot_type' => isset($row->snapshot_type) && is_string($row->snapshot_type) && $row->snapshot_type !== ''
                ? $row->snapshot_type
                : $this->inferSnapshotTypeFromRow($row),
            'quote_token' => $row->quote_token !== null ? (string) $row->quote_token : null,
            'version_fingerprint' => $row->version_fingerprint !== null ? (string) $row->version_fingerprint : null,
            'order_no' => $row->order_no !== null ? (string) $row->order_no : null,
            'parent_order_no' => $row->parent_order_no !== null ? (string) $row->parent_order_no : null,
            'renewal_no' => $row->renewal_no !== null ? (string) $row->renewal_no : null,
            'billing_result' => is_string($row->billing_result) ? json_decode($row->billing_result, true, 512, JSON_THROW_ON_ERROR) : [],
            'price_breakdown' => [
                'lines' => $details,
                'summary' => is_string($row->price_breakdown)
                    ? ((json_decode($row->price_breakdown, true, 512, JSON_THROW_ON_ERROR)['summary'] ?? []))
                    : [],
            ],
            'payload' => is_string($row->request_payload) ? json_decode($row->request_payload, true, 512, JSON_THROW_ON_ERROR) : [],
            'committed' => $row->committed_at !== null,
            'captured_at' => $row->committed_at !== null ? (string) $row->committed_at : null,
        ];
    }

    private function usesDatabase(): bool
    {
        $container = Container::getInstance();

        return $container instanceof Container
            && $container->bound('db')
            && DB::getSchemaBuilder()->hasTable('billing_snapshots')
            && DB::getSchemaBuilder()->hasTable('billing_details');
    }

    /**
     * @param array<string, mixed> $line
     */
    private function inferDetailType(array $line): string
    {
        return match ((string) ($line['code'] ?? 'detail')) {
            'package_price' => 'package_block',
            'minimum_charge_floor' => 'minimum_charge',
            default => 'time_slice',
        };
    }

    private function inferSnapshotTypeFromRow(object $row): string
    {
        return $row->order_no !== null ? 'settlement' : 'preview';
    }

    private function normalizeTimestamp(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return (new DateTimeImmutable($value))->format('Y-m-d H:i:s');
    }
}
