<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

use App\Modules\Settlement\Domain\Enums\WithdrawalStatus;
use InvalidArgumentException;

class WithdrawalAuditService
{
    public function __construct(
        private readonly WithdrawalApplicationService $withdrawalApplicationService,
        private readonly SettlementWalletService $settlementWalletService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function approve(string $requestNo, int $operatorId): array
    {
        $request = $this->withdrawalApplicationService->find($requestNo)
            ?? throw new InvalidArgumentException('Withdrawal request not found.');

        $from = WithdrawalStatus::from($request['status']);
        if (! $from->canTransitionTo(WithdrawalStatus::APPROVED)) {
            throw new InvalidArgumentException('Withdrawal request cannot be approved from current status.');
        }

        $request['status'] = WithdrawalStatus::APPROVED->value;
        $request['approved_by'] = $operatorId;

        return $this->withdrawalApplicationService->replace($request, $from->value, 'approved');
    }

    /**
     * @return array<string, mixed>
     */
    public function reject(string $requestNo, int $operatorId, string $reason): array
    {
        $request = $this->withdrawalApplicationService->find($requestNo)
            ?? throw new InvalidArgumentException('Withdrawal request not found.');

        $from = WithdrawalStatus::from($request['status']);
        if (! $from->canTransitionTo(WithdrawalStatus::REJECTED)) {
            throw new InvalidArgumentException('Withdrawal request cannot be rejected from current status.');
        }

        $releaseTransaction = $this->settlementWalletService->post([
            'franchisee_id' => $request['franchisee_id'],
            'wallet_type' => $request['wallet_type'],
            'transaction_type' => 'release',
            'amount' => $request['amount'],
            'source_module' => 'settlement',
            'source_type' => 'withdraw_rejected',
            'source_id' => $request['request_no'],
            'idempotency_key' => sprintf('withdraw:release:%s', $request['request_no']),
        ]);

        $request['status'] = WithdrawalStatus::REJECTED->value;
        $request['rejected_by'] = $operatorId;
        $request['reject_reason'] = $reason;
        $request['release_transaction_id'] = $releaseTransaction['id'];

        return $this->withdrawalApplicationService->replace($request, $from->value, 'rejected');
    }
}
