<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

use App\Modules\Settlement\Domain\DTO\WithdrawalApplyRequestDto;
use App\Modules\Settlement\Domain\Enums\PayoutStatus;
use App\Modules\Settlement\Domain\Enums\WithdrawalStatus;
use App\Modules\Settlement\Infrastructure\Gateways\HuifuChannelGateway;
use InvalidArgumentException;

class WithdrawalPayoutService
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $payoutRecords = [];

    private int $nextPayoutId = 1;

    public function __construct(
        private readonly WithdrawalApplicationService $withdrawalApplicationService,
        private readonly SettlementWalletService $settlementWalletService,
        private readonly HuifuChannelGateway $huifuChannelGateway,
    ) {
    }

    /**
     * @return array{request: array<string, mixed>, payout_record: array<string, mixed>, channel_result: array<string, mixed>}
     */
    public function submit(string $requestNo): array
    {
        $request = $this->withdrawalApplicationService->find($requestNo)
            ?? throw new InvalidArgumentException('Withdrawal request not found.');

        $from = WithdrawalStatus::from($request['status']);
        if (! $from->canTransitionTo(WithdrawalStatus::PAYING)) {
            throw new InvalidArgumentException('Withdrawal request cannot enter payout from current status.');
        }

        $channelResult = $this->huifuChannelGateway->submitWithdrawal(new WithdrawalApplyRequestDto(
            requestNo: $request['request_no'],
            franchiseeId: $request['franchisee_id'],
            walletType: $request['wallet_type'],
            amount: $request['amount'],
            feeAmount: $request['fee_amount'],
            channelAccountId: (string) $request['channel_account_id'],
            idempotencyKey: $request['idempotency_key'],
            remark: $request['remark'] ?? null,
        ));

        $payoutRecord = [
            'id' => $this->nextPayoutId++,
            'withdraw_request_id' => $request['id'],
            'request_no' => $request['request_no'],
            'payout_no' => sprintf('PO-%04d', $this->nextPayoutId - 1),
            'status' => PayoutStatus::PROCESSING->value,
            'channel_type' => 'huifu',
            'huifu_account_id' => $request['channel_account_id'],
            'external_trade_no' => $channelResult['external_trade_no'] ?? null,
            'submitted_amount' => $request['amount'],
            'paid_amount' => $request['net_amount'],
            'wallet_transaction_id' => null,
            'channel_resp_code' => $channelResult['channel_resp_code'] ?? null,
            'channel_resp_desc' => $channelResult['channel_resp_desc'] ?? null,
            'query_retry_count' => 0,
        ];

        $this->payoutRecords[$requestNo] = $payoutRecord;
        $request['status'] = WithdrawalStatus::PAYING->value;
        $request['current_payout_record_id'] = $payoutRecord['id'];
        $updatedRequest = $this->withdrawalApplicationService->replace($request, $from->value, 'payout_submitted');

        return [
            'request' => $updatedRequest,
            'payout_record' => $payoutRecord,
            'channel_result' => $channelResult,
        ];
    }

    /**
     * @return array{request: array<string, mixed>, payout_record: array<string, mixed>, channel_result: array<string, mixed>}
     */
    public function query(string $requestNo): array
    {
        $request = $this->withdrawalApplicationService->find($requestNo)
            ?? throw new InvalidArgumentException('Withdrawal request not found.');
        $record = $this->payoutRecords[$requestNo]
            ?? throw new InvalidArgumentException('Withdrawal payout record not found.');

        $channelResult = $this->huifuChannelGateway->queryWithdrawal($requestNo, $record['external_trade_no']);
        $record['query_retry_count']++;
        $record['channel_resp_code'] = $channelResult['channel_resp_code'];
        $record['channel_resp_desc'] = $channelResult['channel_resp_desc'];

        if ($record['status'] === PayoutStatus::SUCCEEDED->value) {
            $this->payoutRecords[$requestNo] = $record;

            return [
                'request' => $request,
                'payout_record' => $record,
                'channel_result' => $channelResult,
            ];
        }

        if (($channelResult['status'] ?? null) === 'succeeded') {
            $record['status'] = PayoutStatus::SUCCEEDED->value;
            $payoutTransaction = $this->settlementWalletService->post([
                'franchisee_id' => $request['franchisee_id'],
                'wallet_type' => $request['wallet_type'],
                'transaction_type' => 'payout',
                'amount' => $request['amount'],
                'source_module' => 'settlement',
                'source_type' => 'withdraw_payout',
                'source_id' => $request['request_no'],
                'idempotency_key' => sprintf('withdraw:payout:%s', $request['request_no']),
            ]);
            $record['wallet_transaction_id'] = $payoutTransaction['id'];
            $request['status'] = WithdrawalStatus::PAID->value;
            $request = $this->withdrawalApplicationService->replace(
                $request,
                WithdrawalStatus::PAYING->value,
                'payout_succeeded',
            );
        }

        $this->payoutRecords[$requestNo] = $record;

        return [
            'request' => $request,
            'payout_record' => $record,
            'channel_result' => $channelResult,
        ];
    }

    /**
     * @return array{request: array<string, mixed>, payout_record: array<string, mixed>, channel_result: array<string, mixed>}
     */
    public function markFailedAndRelease(string $requestNo, string $reason): array
    {
        $request = $this->withdrawalApplicationService->find($requestNo)
            ?? throw new InvalidArgumentException('Withdrawal request not found.');
        $record = $this->payoutRecords[$requestNo]
            ?? throw new InvalidArgumentException('Withdrawal payout record not found.');

        $releaseTransaction = $this->settlementWalletService->post([
            'franchisee_id' => $request['franchisee_id'],
            'wallet_type' => $request['wallet_type'],
            'transaction_type' => 'release',
            'amount' => $request['amount'],
            'source_module' => 'settlement',
            'source_type' => 'withdraw_payout_failed',
            'source_id' => $request['request_no'],
            'idempotency_key' => sprintf('withdraw:release:payout_failed:%s', $request['request_no']),
        ]);

        $record['status'] = PayoutStatus::FAILED->value;
        $record['channel_resp_desc'] = $reason;
        $request['status'] = WithdrawalStatus::PAYOUT_FAILED->value;
        $request['release_transaction_id'] = $releaseTransaction['id'];
        $updatedRequest = $this->withdrawalApplicationService->replace(
            $request,
            WithdrawalStatus::PAYING->value,
            'payout_failed',
        );
        $this->payoutRecords[$requestNo] = $record;

        return [
            'request' => $updatedRequest,
            'payout_record' => $record,
            'channel_result' => [
                'action' => 'mark_failed_and_release',
                'channel_resp_desc' => $reason,
            ],
        ];
    }

    /**
     * @return array{request: array<string, mixed>, payout_record: array<string, mixed>, channel_result: array<string, mixed>}
     */
    public function retry(string $requestNo): array
    {
        $request = $this->withdrawalApplicationService->find($requestNo)
            ?? throw new InvalidArgumentException('Withdrawal request not found.');
        $record = $this->payoutRecords[$requestNo]
            ?? throw new InvalidArgumentException('Withdrawal payout record not found.');

        if (! in_array($record['status'], [PayoutStatus::FAILED->value, PayoutStatus::NEEDS_RETRY->value], true)) {
            throw new InvalidArgumentException('Only failed payout records can be retried.');
        }

        $channelResult = $this->huifuChannelGateway->retryWithdrawal($requestNo, $record['external_trade_no']);
        $record['status'] = PayoutStatus::PROCESSING->value;
        $record['channel_resp_code'] = $channelResult['channel_resp_code'] ?? null;
        $record['channel_resp_desc'] = $channelResult['channel_resp_desc'] ?? null;
        $this->payoutRecords[$requestNo] = $record;

        if ($request['status'] === WithdrawalStatus::PAYOUT_FAILED->value) {
            $request['status'] = WithdrawalStatus::PAYING->value;
            $request = $this->withdrawalApplicationService->replace(
                $request,
                WithdrawalStatus::PAYOUT_FAILED->value,
                'payout_retry',
            );
        }

        return [
            'request' => $request,
            'payout_record' => $record,
            'channel_result' => $channelResult,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function payoutRecord(string $requestNo): ?array
    {
        return $this->payoutRecords[$requestNo] ?? null;
    }
}
