<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Application\Services;

use App\Modules\Settlement\Application\Services\SettlementWalletService;
use App\Modules\Wallet\Application\Projectors\AccountLedgerProjector;
use App\Modules\Wallet\Domain\DTO\WalletAdjustmentRequestDto;
use InvalidArgumentException;

class WalletAdjustmentService
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $adjustments = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $logs = [];

    private int $nextId = 1;

    public function __construct(
        private readonly SettlementWalletService $settlementWalletService,
        private readonly AccountLedgerProjector $accountLedgerProjector,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function submit(WalletAdjustmentRequestDto $request): array
    {
        $adjustment = [
            'id' => $this->nextId++,
            'adjustment_no' => $request->adjustmentNo,
            'franchisee_id' => $request->franchiseeId,
            'wallet_type' => $request->walletType,
            'adjustment_type' => $request->adjustmentType,
            'amount' => $this->normalizeAmount($request->amount),
            'reason' => $request->reason,
            'source_module' => $request->sourceModule,
            'source_type' => $request->sourceType,
            'source_id' => $request->sourceId !== '' ? $request->sourceId : $request->adjustmentNo,
            'idempotency_key' => $request->idempotencyKey !== ''
                ? $request->idempotencyKey
                : sprintf('wallet_adjustment:%s', $request->adjustmentNo),
            'status' => 'pending_approval',
            'applicant_id' => $request->applicantId,
            'occurred_at' => ($request->occurredAt ?? new \DateTimeImmutable())->format(DATE_ATOM),
        ];

        $this->adjustments[$request->adjustmentNo] = $adjustment;
        $this->logs[] = [
            'adjustment_no' => $request->adjustmentNo,
            'action' => 'submitted',
            'after' => $adjustment,
            'occurred_at' => $adjustment['occurred_at'],
        ];

        return $adjustment;
    }

    /**
     * @return array{adjustment: array<string, mixed>, transaction: array<string, mixed>, ledger: \App\Modules\Wallet\Domain\DTO\AccountLedgerEntryDto}
     */
    public function approve(string $adjustmentNo, int $reviewerId, ?string $remark = null): array
    {
        $adjustment = $this->adjustments[$adjustmentNo] ?? null;

        if ($adjustment === null) {
            throw new InvalidArgumentException('Adjustment request not found.');
        }

        if ($adjustment['status'] !== 'pending_approval') {
            throw new InvalidArgumentException('Only pending adjustment requests can be approved.');
        }

        $transaction = $this->settlementWalletService->post([
            'franchisee_id' => $adjustment['franchisee_id'],
            'wallet_type' => $adjustment['wallet_type'],
            'transaction_type' => $adjustment['adjustment_type'],
            'amount' => $adjustment['amount'],
            'source_module' => $adjustment['source_module'],
            'source_type' => 'wallet_adjustment',
            'source_id' => $adjustment['source_id'],
            'idempotency_key' => $adjustment['idempotency_key'],
            'remark' => $remark ?? $adjustment['reason'],
            'occurred_at' => $adjustment['occurred_at'],
        ]);

        $adjustment['status'] = 'approved';
        $adjustment['reviewer_id'] = $reviewerId;
        $adjustment['review_remark'] = $remark;
        $adjustment['approved_transaction_id'] = $transaction['id'];
        $adjustment['approved_at'] = $transaction['occurred_at'];
        $this->adjustments[$adjustmentNo] = $adjustment;
        $this->logs[] = [
            'adjustment_no' => $adjustmentNo,
            'action' => 'approved',
            'after' => $adjustment,
            'occurred_at' => $adjustment['approved_at'],
        ];

        return [
            'adjustment' => $adjustment,
            'transaction' => $transaction,
            'ledger' => $this->accountLedgerProjector->projectSettlementTransaction($transaction),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function reject(string $adjustmentNo, int $reviewerId, string $remark): array
    {
        $adjustment = $this->adjustments[$adjustmentNo] ?? null;

        if ($adjustment === null) {
            throw new InvalidArgumentException('Adjustment request not found.');
        }

        if ($adjustment['status'] !== 'pending_approval') {
            throw new InvalidArgumentException('Only pending adjustment requests can be rejected.');
        }

        $adjustment['status'] = 'rejected';
        $adjustment['reviewer_id'] = $reviewerId;
        $adjustment['review_remark'] = $remark;
        $adjustment['rejected_at'] = date(DATE_ATOM);
        $this->adjustments[$adjustmentNo] = $adjustment;
        $this->logs[] = [
            'adjustment_no' => $adjustmentNo,
            'action' => 'rejected',
            'after' => $adjustment,
            'occurred_at' => $adjustment['rejected_at'],
        ];

        return $adjustment;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function adjustment(string $adjustmentNo): ?array
    {
        return $this->adjustments[$adjustmentNo] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function logs(): array
    {
        return $this->logs;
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
