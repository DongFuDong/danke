<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Application\Services;

class ReconciliationRunService
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $runs = [];

    /**
     * @var array<string, list<array<string, mixed>>>
     */
    private array $runItems = [];

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $differences = [];

    /**
     * @var array<string, list<array<string, mixed>>>
     */
    private array $differenceActions = [];

    private int $nextRunId = 1;

    private int $nextDifferenceId = 1;

    /**
     * @param list<array<string, mixed>> $localFacts
     * @param list<array<string, mixed>> $channelFacts
     * @return array{run: array<string, mixed>, items: list<array<string, mixed>>, differences: list<array<string, mixed>>}
     */
    public function reconcile(
        string $runNo,
        string $runType,
        array $localFacts,
        array $channelFacts,
    ): array {
        $items = [];
        $differences = [];
        $localByKey = [];

        foreach ($localFacts as $fact) {
            $localByKey[$this->key($fact)] = $fact;
        }

        foreach ($channelFacts as $fact) {
            $key = $this->key($fact);
            $local = $localByKey[$key] ?? null;
            $difference = $this->differenceFor($runNo, $runType, $key, $local, $fact);

            $items[] = [
                'run_no' => $runNo,
                'business_key' => $key,
                'local_fact' => $local,
                'channel_fact' => $fact,
                'status' => $difference === null ? 'matched' : 'difference',
            ];

            if ($difference !== null) {
                $differences[] = $difference;
                $this->differences[$difference['difference_no']] = $difference;
            }
        }

        foreach ($localFacts as $fact) {
            $key = $this->key($fact);
            $existsInChannel = false;

            foreach ($channelFacts as $channelFact) {
                if ($this->key($channelFact) === $key) {
                    $existsInChannel = true;
                    break;
                }
            }

            if ($existsInChannel) {
                continue;
            }

            $difference = $this->buildDifference(
                runNo: $runNo,
                runType: $runType,
                businessKey: $key,
                differenceType: 'local_only',
                localFact: $fact,
                channelFact: null,
            );
            $differences[] = $difference;
            $items[] = [
                'run_no' => $runNo,
                'business_key' => $key,
                'local_fact' => $fact,
                'channel_fact' => null,
                'status' => 'difference',
            ];
            $this->differences[$difference['difference_no']] = $difference;
        }

        $run = [
            'id' => $this->nextRunId++,
            'run_no' => $runNo,
            'run_type' => $runType,
            'status' => 'completed',
            'difference_count' => count($differences),
            'item_count' => count($items),
        ];

        $this->runs[$runNo] = $run;
        $this->runItems[$runNo] = $items;

        return [
            'run' => $run,
            'items' => $items,
            'differences' => $differences,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listDifferences(): array
    {
        return array_values($this->differences);
    }

    /**
     * @return array{difference: ?array<string, mixed>, actions: list<array<string, mixed>>}
     */
    public function differenceDetail(string $differenceNo): array
    {
        return [
            'difference' => $this->differences[$differenceNo] ?? null,
            'actions' => $this->differenceActions[$differenceNo] ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resolveDifference(string $differenceNo, string $action, ?string $remark = null): array
    {
        $difference = $this->differences[$differenceNo] ?? null;

        if ($difference === null) {
            return [
                'difference_no' => $differenceNo,
                'status' => 'missing',
            ];
        }

        $difference['status'] = 'resolved';
        $this->differences[$differenceNo] = $difference;
        $this->differenceActions[$differenceNo][] = [
            'difference_no' => $differenceNo,
            'action' => $action,
            'remark' => $remark,
        ];

        return $difference;
    }

    /**
     * @param array<string, mixed>|null $local
     * @param array<string, mixed>|null $channel
     * @return array<string, mixed>|null
     */
    private function differenceFor(
        string $runNo,
        string $runType,
        string $key,
        ?array $local,
        ?array $channel,
    ): ?array {
        if ($local === null && $channel !== null) {
            return $this->buildDifference($runNo, $runType, $key, 'missing_local_fact', null, $channel);
        }

        if ($local !== null && $channel === null) {
            return $this->buildDifference($runNo, $runType, $key, 'missing_channel_fact', $local, null);
        }

        if ($local === null || $channel === null) {
            return null;
        }

        if (($local['duplicate_count'] ?? 1) > 1 || ($channel['duplicate_count'] ?? 1) > 1) {
            return $this->buildDifference($runNo, $runType, $key, 'duplicate_fact', $local, $channel);
        }

        if ($this->normalizeAmount($local['amount'] ?? '0.00') !== $this->normalizeAmount($channel['amount'] ?? '0.00')) {
            return $this->buildDifference($runNo, $runType, $key, 'amount_mismatch', $local, $channel);
        }

        if (($local['status'] ?? null) !== ($channel['status'] ?? null)) {
            return $this->buildDifference($runNo, $runType, $key, 'status_mismatch', $local, $channel);
        }

        return null;
    }

    /**
     * @param array<string, mixed>|null $localFact
     * @param array<string, mixed>|null $channelFact
     * @return array<string, mixed>
     */
    private function buildDifference(
        string $runNo,
        string $runType,
        string $businessKey,
        string $differenceType,
        ?array $localFact,
        ?array $channelFact,
    ): array {
        return [
            'id' => $this->nextDifferenceId++,
            'difference_no' => sprintf('DIFF-%s-%04d', strtoupper(substr($runType, 0, 3)), $this->nextDifferenceId - 1),
            'run_no' => $runNo,
            'run_type' => $runType,
            'business_key' => $businessKey,
            'difference_type' => $differenceType,
            'status' => 'pending',
            'local_fact' => $localFact,
            'channel_fact' => $channelFact,
        ];
    }

    /**
     * @param array<string, mixed> $fact
     */
    private function key(array $fact): string
    {
        return (string) (
            $fact['channel_trade_no']
            ?? $fact['payment_order_no']
            ?? $fact['refund_transaction_no']
            ?? $fact['withdraw_request_no']
            ?? $fact['business_key']
            ?? uniqid('fact-', true)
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
}
