<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Infrastructure\Gateways;

use App\Modules\Settlement\Domain\DTO\BankBindingRequestDto;
use App\Modules\Settlement\Domain\DTO\HuifuAccountRequestDto;
use App\Modules\Settlement\Domain\DTO\WithdrawalApplyRequestDto;

class HuifuChannelGateway
{
    /**
     * @return array<string, mixed>
     */
    public function openAccount(HuifuAccountRequestDto $dto): array
    {
        return [
            'action' => 'open_account',
            'channel' => 'huifu',
            'successful' => false,
            'status' => 'placeholder',
            'account_no' => $dto->accountNo,
            'franchisee_id' => $dto->franchiseeId,
            'channel_resp_code' => 'HUIFU_PLACEHOLDER',
            'channel_resp_desc' => 'HuifuChannelGateway skeleton open-account placeholder only.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function modifyAccount(HuifuAccountRequestDto $dto): array
    {
        return [
            'action' => 'modify_account',
            'channel' => 'huifu',
            'successful' => false,
            'status' => 'placeholder',
            'account_no' => $dto->accountNo,
            'channel_resp_code' => 'HUIFU_PLACEHOLDER',
            'channel_resp_desc' => 'HuifuChannelGateway skeleton modify-account placeholder only.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function bindBankCard(BankBindingRequestDto $dto): array
    {
        return [
            'action' => 'bind_bank_card',
            'channel' => 'huifu',
            'successful' => false,
            'status' => 'placeholder',
            'account_no' => $dto->accountNo,
            'bank_account_no' => $dto->bankAccountNo,
            'channel_resp_code' => 'HUIFU_PLACEHOLDER',
            'channel_resp_desc' => 'HuifuChannelGateway skeleton bind-card placeholder only.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function syncAccountStatus(string $accountNo): array
    {
        return [
            'action' => 'sync_account_status',
            'channel' => 'huifu',
            'successful' => true,
            'status' => 'active',
            'account_no' => $accountNo,
            'channel_resp_code' => '000000',
            'channel_resp_desc' => 'Placeholder Huifu account status sync result.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function syncChannelBalance(string $accountNo): array
    {
        return [
            'action' => 'sync_channel_balance',
            'channel' => 'huifu',
            'successful' => true,
            'status' => 'synced',
            'account_no' => $accountNo,
            'available_balance' => '0.00',
            'channel_resp_code' => '000000',
            'channel_resp_desc' => 'Placeholder Huifu channel balance sync result.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function submitWithdrawal(WithdrawalApplyRequestDto $dto): array
    {
        return [
            'action' => 'submit_withdrawal',
            'channel' => 'huifu',
            'successful' => false,
            'status' => 'placeholder',
            'request_no' => $dto->requestNo,
            'external_trade_no' => 'HF-' . strtoupper(substr(sha1($dto->requestNo), 0, 12)),
            'channel_resp_code' => 'HUIFU_PLACEHOLDER',
            'channel_resp_desc' => 'HuifuChannelGateway skeleton withdraw-submit placeholder only.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function queryWithdrawal(string $requestNo, ?string $externalTradeNo = null): array
    {
        return [
            'action' => 'query_withdrawal',
            'channel' => 'huifu',
            'successful' => true,
            'status' => 'processing',
            'request_no' => $requestNo,
            'external_trade_no' => $externalTradeNo,
            'channel_resp_code' => '000000',
            'channel_resp_desc' => 'Placeholder Huifu withdraw query result.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function retryWithdrawal(string $requestNo, ?string $externalTradeNo = null): array
    {
        return [
            'action' => 'retry_withdrawal',
            'channel' => 'huifu',
            'successful' => false,
            'status' => 'placeholder',
            'request_no' => $requestNo,
            'external_trade_no' => $externalTradeNo,
            'channel_resp_code' => 'HUIFU_PLACEHOLDER',
            'channel_resp_desc' => 'HuifuChannelGateway skeleton withdraw-retry placeholder only.',
        ];
    }
}
