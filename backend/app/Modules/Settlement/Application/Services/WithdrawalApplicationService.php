<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

use App\Modules\Settlement\Domain\DTO\WithdrawalApplyRequestDto;
use App\Modules\Settlement\Domain\Enums\WithdrawalStatus;
use InvalidArgumentException;

class WithdrawalApplicationService
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $requests = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $statusLogs = [];

    private int $nextId = 1;

    public function __construct(
        private readonly SettlementWalletService $settlementWalletService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function apply(WithdrawalApplyRequestDto $dto): array
    {
        if (isset($this->requests[$dto->requestNo])) {
            throw new InvalidArgumentException('Duplicate withdrawal request no.');
        }

        if ($this->findByIdempotencyKey($dto->idempotencyKey) !== null) {
            throw new InvalidArgumentException('Duplicate withdrawal idempotency key.');
        }

        $amount = $this->normalizeAmount($dto->amount);
        $feeAmount = $this->normalizeAmount($dto->feeAmount);

        if ($this->toCents($amount) <= 0) {
            throw new InvalidArgumentException('Withdrawal amount must be greater than zero.');
        }

        if ($this->toCents($amount) > 100000000) {
            throw new InvalidArgumentException('Withdrawal amount is out of supported range.');
        }

        if ($this->toCents($feeAmount) < 0 || $this->toCents($feeAmount) > $this->toCents($amount)) {
            throw new InvalidArgumentException('Withdrawal fee amount is invalid.');
        }

        $freezeTransaction = $this->settlementWalletService->post([
            'franchisee_id' => $dto->franchiseeId,
            'wallet_type' => $dto->walletType,
            'transaction_type' => 'freeze',
            'amount' => $amount,
            'source_module' => 'settlement',
            'source_type' => 'withdraw_request',
            'source_id' => $dto->requestNo,
            'idempotency_key' => sprintf('withdraw:freeze:%s', $dto->requestNo),
        ]);

        $request = [
            'id' => $this->nextId++,
            'request_no' => $dto->requestNo,
            'franchisee_id' => $dto->franchiseeId,
            'wallet_type' => $dto->walletType,
            'amount' => $amount,
            'fee_amount' => $feeAmount,
            'net_amount' => $this->formatAmount($this->toCents($amount) - $this->toCents($feeAmount)),
            'channel_account_id' => $dto->channelAccountId,
            'status' => WithdrawalStatus::PENDING_REVIEW->value,
            'freeze_transaction_id' => $freezeTransaction['id'],
            'current_payout_record_id' => null,
            'idempotency_key' => $dto->idempotencyKey,
            'remark' => $dto->remark,
        ];

        $this->requests[$dto->requestNo] = $request;
        $this->statusLogs[] = $this->makeLog($request['request_no'], null, $request['status'], 'requested');

        return $request;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $requestNo): ?array
    {
        return $this->requests[$requestNo] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function query(?int $franchiseeId = null): array
    {
        return array_values(array_filter(
            $this->requests,
            static fn (array $request): bool => $franchiseeId === null || $request['franchisee_id'] === $franchiseeId,
        ));
    }

    /**
     * @param array<string, mixed> $request
     */
    public function replace(array $request, ?string $fromStatus = null, string $action = 'updated'): array
    {
        $this->requests[$request['request_no']] = $request;
        $this->statusLogs[] = $this->makeLog($request['request_no'], $fromStatus, $request['status'], $action);

        return $request;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function statusLogs(): array
    {
        return $this->statusLogs;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findByIdempotencyKey(string $idempotencyKey): ?array
    {
        foreach ($this->requests as $request) {
            if ($request['idempotency_key'] === $idempotencyKey) {
                return $request;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function makeLog(string $requestNo, ?string $fromStatus, string $toStatus, string $action): array
    {
        return [
            'request_no' => $requestNo,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'action' => $action,
        ];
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

    private function toCents(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function formatAmount(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
