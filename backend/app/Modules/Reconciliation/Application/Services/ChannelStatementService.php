<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Application\Services;

use App\Modules\Reconciliation\Domain\DTO\ChannelStatementBatchDto;
use App\Modules\Reconciliation\Domain\DTO\ChannelStatementRecordDto;

class ChannelStatementService
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $batches = [];

    /**
     * @var array<string, list<ChannelStatementRecordDto>>
     */
    private array $recordsByBatch = [];

    /**
     * @return array<string, mixed>
     */
    public function pull(string $channelType, string $statementType, string $statementDate): array
    {
        return [
            'action' => 'pull_statement',
            'channel_type' => $channelType,
            'statement_type' => $statementType,
            'statement_date' => $statementDate,
            'status' => 'placeholder',
            'message' => 'Channel statement pull skeleton prepared.',
        ];
    }

    /**
     * @return array{batch: array<string, mixed>, records: list<ChannelStatementRecordDto>}
     */
    public function import(ChannelStatementBatchDto $batch): array
    {
        $normalized = [];

        foreach ($batch->rawRows as $index => $row) {
            $normalized[] = $this->normalizeRow(
                batchNo: $batch->batchNo,
                channelType: $batch->channelType,
                statementType: $batch->statementType,
                row: $row,
                index: $index + 1,
            );
        }

        $batchPayload = [
            'batch_no' => $batch->batchNo,
            'channel_type' => $batch->channelType,
            'statement_type' => $batch->statementType,
            'statement_date' => $batch->statementDate,
            'source_type' => $batch->sourceType,
            'record_count' => count($normalized),
            'status' => 'imported',
        ];

        $this->batches[$batch->batchNo] = $batchPayload;
        $this->recordsByBatch[$batch->batchNo] = $normalized;

        return [
            'batch' => $batchPayload,
            'records' => $normalized,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listBatches(): array
    {
        return array_values($this->batches);
    }

    /**
     * @return array{batch: ?array<string, mixed>, records: list<ChannelStatementRecordDto>}
     */
    public function detail(string $batchNo): array
    {
        return [
            'batch' => $this->batches[$batchNo] ?? null,
            'records' => $this->recordsByBatch[$batchNo] ?? [],
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function normalizeRow(
        string $batchNo,
        string $channelType,
        string $statementType,
        array $row,
        int $index,
    ): ChannelStatementRecordDto {
        $amount = $this->normalizeAmount($row['amount'] ?? '0.00');
        $status = (string) ($row['status'] ?? 'unknown');
        $businessType = (string) ($row['business_type'] ?? $statementType);

        return new ChannelStatementRecordDto(
            recordNo: sprintf('%s-%04d', $batchNo, $index),
            batchNo: $batchNo,
            channelType: $channelType,
            statementType: $statementType,
            businessType: $businessType,
            channelTradeNo: $this->stringOrNull($row['channel_trade_no'] ?? null),
            paymentOrderNo: $this->stringOrNull($row['payment_order_no'] ?? null),
            refundTransactionNo: $this->stringOrNull($row['refund_transaction_no'] ?? null),
            amount: $amount,
            status: $status,
            rawPayload: $row,
            normalizedPayload: [
                'amount' => $amount,
                'status' => $status,
                'business_type' => $businessType,
            ],
        );
    }

    private function normalizeAmount(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            return number_format((float) $value, 2, '.', '');
        }

        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            return number_format((float) $value, 2, '.', '');
        }

        return '0.00';
    }

    private function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }
}
