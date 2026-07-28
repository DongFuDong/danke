<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Settlement\Application\Services;

use App\Modules\Settlement\Application\Services\HuifuAccountApplicationService;
use App\Modules\Settlement\Application\Services\HuifuAccountSyncService;
use App\Modules\Settlement\Application\Services\SettlementChannelReconcileService;
use App\Modules\Settlement\Application\Services\SettlementWalletService;
use App\Modules\Settlement\Application\Services\WithdrawalApplicationService;
use App\Modules\Settlement\Application\Services\WithdrawalAuditService;
use App\Modules\Settlement\Application\Services\WithdrawalPayoutService;
use App\Modules\Settlement\Domain\DTO\BankBindingRequestDto;
use App\Modules\Settlement\Domain\DTO\HuifuAccountRequestDto;
use App\Modules\Settlement\Domain\DTO\WithdrawalApplyRequestDto;
use App\Modules\Settlement\Domain\Enums\PayoutStatus;
use App\Modules\Settlement\Domain\Enums\SettlementStatus;
use App\Modules\Settlement\Domain\Enums\WithdrawalStatus;
use App\Modules\Settlement\Infrastructure\Gateways\HuifuChannelGateway;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class HuifuSettlementServicesTest extends TestCase
{
    public function test_open_account_validation_rejects_missing_subject_name(): void
    {
        $service = new HuifuAccountApplicationService(new HuifuChannelGateway());

        $this->expectException(InvalidArgumentException::class);
        $service->openAccount(new HuifuAccountRequestDto(
            franchiseeId: 1,
            accountNo: 'HF-ACC-1',
            subjectType: 'merchant',
            subjectName: '',
            merchantNo: 'M-1',
        ));
    }

    public function test_subject_change_marks_existing_account_for_reopen(): void
    {
        $service = new HuifuAccountApplicationService(new HuifuChannelGateway());
        $service->openAccount(new HuifuAccountRequestDto(
            franchiseeId: 2,
            accountNo: 'HF-ACC-2',
            subjectType: 'merchant',
            subjectName: 'Old Subject',
            merchantNo: 'M-2',
        ));

        $result = $service->openAccount(new HuifuAccountRequestDto(
            franchiseeId: 2,
            accountNo: 'HF-ACC-2',
            subjectType: 'merchant',
            subjectName: 'New Subject',
            merchantNo: 'M-2',
        ));

        $this->assertSame('reopening_required', $result['status']);
        $this->assertSame('subject_changed', $result['reopen_reason']);
    }

    public function test_bind_card_failure_is_returned_without_marking_binding_successful(): void
    {
        $service = new HuifuAccountApplicationService(new class extends HuifuChannelGateway {
            public function bindBankCard(BankBindingRequestDto $dto): array
            {
                return parent::bindBankCard($dto);
            }
        });

        $service->openAccount(new HuifuAccountRequestDto(
            franchiseeId: 3,
            accountNo: 'HF-ACC-3',
            subjectType: 'merchant',
            subjectName: 'Subject 3',
            merchantNo: 'M-3',
        ));

        $result = $service->bindBankCard(new BankBindingRequestDto(
            accountNo: 'HF-ACC-3',
            bankAccountNo: '6222020000000000',
            bankAccountName: 'Merchant 3',
            bankCode: 'ICBC',
            bankMobile: '13800000000',
        ));

        $this->assertFalse($result['successful']);
        $this->assertSame('bind_failed', $result['status']);
    }

    public function test_duplicate_withdraw_request_and_amount_out_of_range_are_rejected(): void
    {
        $walletService = new SettlementWalletService();
        $walletService->post([
            'franchisee_id' => 4001,
            'wallet_type' => 'settlement',
            'transaction_type' => 'credit',
            'amount' => '2000.00',
            'source_module' => 'seed',
            'source_type' => 'opening_balance',
            'source_id' => 'OPEN-4001',
            'idempotency_key' => 'seed:settlement:4001',
        ]);

        $service = new WithdrawalApplicationService($walletService);
        $service->apply(new WithdrawalApplyRequestDto(
            requestNo: 'WD-4001',
            franchiseeId: 4001,
            walletType: 'settlement',
            amount: '200.00',
            feeAmount: '5.00',
            channelAccountId: 'HF-ACC-4001',
            idempotencyKey: 'withdraw:4001',
        ));

        try {
            $service->apply(new WithdrawalApplyRequestDto(
                requestNo: 'WD-4001',
                franchiseeId: 4001,
                walletType: 'settlement',
                amount: '200.00',
                feeAmount: '5.00',
                channelAccountId: 'HF-ACC-4001',
                idempotencyKey: 'withdraw:4001:dup',
            ));
            $this->fail('Expected duplicate request exception.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Duplicate withdrawal request no', $e->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $service->apply(new WithdrawalApplyRequestDto(
            requestNo: 'WD-4002',
            franchiseeId: 4001,
            walletType: 'settlement',
            amount: '1000001.00',
            feeAmount: '0.00',
            channelAccountId: 'HF-ACC-4001',
            idempotencyKey: 'withdraw:4002',
        ));
    }

    public function test_audit_reject_rolls_back_frozen_balance(): void
    {
        $walletService = new SettlementWalletService();
        $walletService->post([
            'franchisee_id' => 4002,
            'wallet_type' => 'settlement',
            'transaction_type' => 'credit',
            'amount' => '500.00',
            'source_module' => 'seed',
            'source_type' => 'opening_balance',
            'source_id' => 'OPEN-4002',
            'idempotency_key' => 'seed:settlement:4002',
        ]);

        $applicationService = new WithdrawalApplicationService($walletService);
        $applicationService->apply(new WithdrawalApplyRequestDto(
            requestNo: 'WD-4002',
            franchiseeId: 4002,
            walletType: 'settlement',
            amount: '120.00',
            feeAmount: '1.00',
            channelAccountId: 'HF-ACC-4002',
            idempotencyKey: 'withdraw:4002',
        ));

        $auditService = new WithdrawalAuditService($applicationService, $walletService);
        $rejected = $auditService->reject('WD-4002', 99, 'manual reject');
        $snapshot = $walletService->snapshot(4002, 'settlement');

        $this->assertSame(WithdrawalStatus::REJECTED->value, $rejected['status']);
        $this->assertNotNull($snapshot);
        $this->assertSame('500.00', $snapshot['available_balance']);
        $this->assertSame('0.00', $snapshot['frozen_balance']);
    }

    public function test_payout_failure_releases_frozen_balance_and_retry_moves_status_back_to_paying(): void
    {
        $walletService = new SettlementWalletService();
        $walletService->post([
            'franchisee_id' => 4003,
            'wallet_type' => 'settlement',
            'transaction_type' => 'credit',
            'amount' => '500.00',
            'source_module' => 'seed',
            'source_type' => 'opening_balance',
            'source_id' => 'OPEN-4003',
            'idempotency_key' => 'seed:settlement:4003',
        ]);

        $applicationService = new WithdrawalApplicationService($walletService);
        $applicationService->apply(new WithdrawalApplyRequestDto(
            requestNo: 'WD-4003',
            franchiseeId: 4003,
            walletType: 'settlement',
            amount: '150.00',
            feeAmount: '2.00',
            channelAccountId: 'HF-ACC-4003',
            idempotencyKey: 'withdraw:4003',
        ));

        $auditService = new WithdrawalAuditService($applicationService, $walletService);
        $auditService->approve('WD-4003', 88);

        $payoutService = new WithdrawalPayoutService(
            $applicationService,
            $walletService,
            new HuifuChannelGateway(),
        );
        $payoutService->submit('WD-4003');
        $failed = $payoutService->markFailedAndRelease('WD-4003', 'channel failed');
        $retried = $payoutService->retry('WD-4003');
        $snapshot = $walletService->snapshot(4003, 'settlement');

        $this->assertSame(WithdrawalStatus::PAYOUT_FAILED->value, $failed['request']['status']);
        $this->assertSame(PayoutStatus::FAILED->value, $failed['payout_record']['status']);
        $this->assertNotNull($snapshot);
        $this->assertSame('500.00', $snapshot['available_balance']);
        $this->assertSame('0.00', $snapshot['frozen_balance']);
        $this->assertSame(WithdrawalStatus::PAYING->value, $retried['request']['status']);
        $this->assertSame(PayoutStatus::PROCESSING->value, $retried['payout_record']['status']);
    }

    public function test_repeat_query_does_not_repeat_payout_posting_after_success(): void
    {
        $walletService = new SettlementWalletService();
        $walletService->post([
            'franchisee_id' => 4004,
            'wallet_type' => 'settlement',
            'transaction_type' => 'credit',
            'amount' => '500.00',
            'source_module' => 'seed',
            'source_type' => 'opening_balance',
            'source_id' => 'OPEN-4004',
            'idempotency_key' => 'seed:settlement:4004',
        ]);

        $applicationService = new WithdrawalApplicationService($walletService);
        $applicationService->apply(new WithdrawalApplyRequestDto(
            requestNo: 'WD-4004',
            franchiseeId: 4004,
            walletType: 'settlement',
            amount: '100.00',
            feeAmount: '2.00',
            channelAccountId: 'HF-ACC-4004',
            idempotencyKey: 'withdraw:4004',
        ));
        $auditService = new WithdrawalAuditService($applicationService, $walletService);
        $auditService->approve('WD-4004', 77);

        $payoutService = new WithdrawalPayoutService(
            $applicationService,
            $walletService,
            new class extends HuifuChannelGateway {
                public function queryWithdrawal(string $requestNo, ?string $externalTradeNo = null): array
                {
                    return [
                        'action' => 'query_withdrawal',
                        'channel' => 'huifu',
                        'successful' => true,
                        'status' => 'succeeded',
                        'request_no' => $requestNo,
                        'external_trade_no' => $externalTradeNo,
                        'channel_resp_code' => '000000',
                        'channel_resp_desc' => 'query success',
                    ];
                }
            },
        );
        $payoutService->submit('WD-4004');
        $first = $payoutService->query('WD-4004');
        $transactionCountAfterFirst = count($walletService->transactions());
        $second = $payoutService->query('WD-4004');

        $this->assertSame(WithdrawalStatus::PAID->value, $first['request']['status']);
        $this->assertSame($transactionCountAfterFirst, count($walletService->transactions()));
        $this->assertSame(WithdrawalStatus::PAID->value, $second['request']['status']);
    }

    public function test_reconcile_service_flags_system_and_channel_balance_difference(): void
    {
        $walletService = new SettlementWalletService();
        $walletService->post([
            'franchisee_id' => 4005,
            'wallet_type' => 'settlement',
            'transaction_type' => 'credit',
            'amount' => '120.00',
            'source_module' => 'seed',
            'source_type' => 'opening_balance',
            'source_id' => 'OPEN-4005',
            'idempotency_key' => 'seed:settlement:4005',
        ]);

        $accountService = new HuifuAccountApplicationService(new HuifuChannelGateway());
        $accountService->openAccount(new HuifuAccountRequestDto(
            franchiseeId: 4005,
            accountNo: 'HF-ACC-4005',
            subjectType: 'merchant',
            subjectName: 'Merchant 4005',
            merchantNo: 'M-4005',
        ));

        $syncService = new HuifuAccountSyncService(
            $accountService,
            new class extends HuifuChannelGateway {
                public function syncChannelBalance(string $accountNo): array
                {
                    return [
                        'action' => 'sync_channel_balance',
                        'channel' => 'huifu',
                        'successful' => true,
                        'status' => 'synced',
                        'account_no' => $accountNo,
                        'available_balance' => '90.00',
                        'channel_resp_code' => '000000',
                        'channel_resp_desc' => 'channel balance synced',
                    ];
                }
            },
        );

        $reconcileService = new SettlementChannelReconcileService($walletService, $syncService);
        $diff = $reconcileService->compareBalance(4005, 'settlement', 'HF-ACC-4005');

        $this->assertTrue($diff->needsAlert);
        $this->assertSame('30.00', $diff->differenceAmount);
    }

    public function test_status_enums_define_expected_transitions(): void
    {
        $this->assertTrue(WithdrawalStatus::PENDING_REVIEW->canTransitionTo(WithdrawalStatus::APPROVED));
        $this->assertTrue(WithdrawalStatus::APPROVED->canTransitionTo(WithdrawalStatus::PAYING));
        $this->assertTrue(WithdrawalStatus::PAYING->canTransitionTo(WithdrawalStatus::PAID));
        $this->assertFalse(WithdrawalStatus::PAID->canTransitionTo(WithdrawalStatus::PAYING));

        $this->assertTrue(PayoutStatus::PENDING->canTransitionTo(PayoutStatus::PROCESSING));
        $this->assertTrue(PayoutStatus::PROCESSING->canTransitionTo(PayoutStatus::SUCCEEDED));
        $this->assertTrue(PayoutStatus::FAILED->canTransitionTo(PayoutStatus::PROCESSING));
        $this->assertFalse(PayoutStatus::SUCCEEDED->canTransitionTo(PayoutStatus::PROCESSING));

        $this->assertSame('active', SettlementStatus::ACTIVE->value);
    }
}
