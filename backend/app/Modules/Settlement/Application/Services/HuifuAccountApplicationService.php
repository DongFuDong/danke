<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

use App\Modules\Settlement\Domain\DTO\BankBindingRequestDto;
use App\Modules\Settlement\Domain\DTO\HuifuAccountRequestDto;
use App\Modules\Settlement\Infrastructure\Gateways\HuifuChannelGateway;
use InvalidArgumentException;

class HuifuAccountApplicationService
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $accounts = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $apiLogs = [];

    private int $nextId = 1;

    public function __construct(
        private readonly HuifuChannelGateway $huifuChannelGateway,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function openAccount(HuifuAccountRequestDto $dto): array
    {
        $this->assertValidOpenRequest($dto);

        $existing = $this->accounts[$dto->accountNo] ?? null;
        if ($existing !== null && $existing['subject_name'] !== $dto->subjectName) {
            $existing['status'] = 'reopening_required';
            $existing['reopen_reason'] = 'subject_changed';
            $this->accounts[$dto->accountNo] = $existing;
        }

        $channelResult = $this->huifuChannelGateway->openAccount($dto);
        $account = [
            'id' => $existing['id'] ?? $this->nextId++,
            'franchisee_id' => $dto->franchiseeId,
            'account_no' => $dto->accountNo,
            'merchant_no' => $dto->merchantNo,
            'subject_type' => $dto->subjectType,
            'subject_name' => $dto->subjectName,
            'status' => $existing['status'] ?? 'pending_channel_activation',
            'channel_type' => 'huifu',
            'subject_profile' => $dto->subjectProfile,
            'business_profile' => $dto->businessProfile,
            'last_channel_resp_code' => $channelResult['channel_resp_code'],
            'last_channel_resp_desc' => $channelResult['channel_resp_desc'],
        ];

        if (isset($existing['reopen_reason'])) {
            $account['reopen_reason'] = $existing['reopen_reason'];
        }

        $this->accounts[$dto->accountNo] = $account;
        $this->logApi('open_account', $dto->accountNo, $channelResult);

        return $account + ['channel_result' => $channelResult];
    }

    /**
     * @return array<string, mixed>
     */
    public function modifyAccount(HuifuAccountRequestDto $dto): array
    {
        $account = $this->accounts[$dto->accountNo] ?? null;

        if ($account === null) {
            throw new InvalidArgumentException('Huifu account does not exist.');
        }

        $channelResult = $this->huifuChannelGateway->modifyAccount($dto);
        $account['subject_name'] = $dto->subjectName;
        $account['subject_profile'] = $dto->subjectProfile;
        $account['business_profile'] = $dto->businessProfile;
        $account['last_channel_resp_code'] = $channelResult['channel_resp_code'];
        $account['last_channel_resp_desc'] = $channelResult['channel_resp_desc'];
        $this->accounts[$dto->accountNo] = $account;
        $this->logApi('modify_account', $dto->accountNo, $channelResult);

        return $account + ['channel_result' => $channelResult];
    }

    /**
     * @return array<string, mixed>
     */
    public function bindBankCard(BankBindingRequestDto $dto): array
    {
        $account = $this->accounts[$dto->accountNo] ?? null;

        if ($account === null) {
            throw new InvalidArgumentException('Huifu account does not exist.');
        }

        $channelResult = $this->huifuChannelGateway->bindBankCard($dto);

        if (! $channelResult['successful']) {
            $this->logApi('bind_bank_card', $dto->accountNo, $channelResult);

            return [
                'successful' => false,
                'status' => 'bind_failed',
                'account_no' => $dto->accountNo,
                'channel_result' => $channelResult,
            ];
        }

        $account['bank_binding'] = [
            'bank_account_no' => $dto->bankAccountNo,
            'bank_account_name' => $dto->bankAccountName,
            'bank_code' => $dto->bankCode,
            'bank_mobile' => $dto->bankMobile,
            'status' => 'bound',
        ];
        $this->accounts[$dto->accountNo] = $account;
        $this->logApi('bind_bank_card', $dto->accountNo, $channelResult);

        return [
            'successful' => true,
            'status' => 'bound',
            'account_no' => $dto->accountNo,
            'channel_result' => $channelResult,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findAccount(string $accountNo): ?array
    {
        return $this->accounts[$accountNo] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function apiLogs(): array
    {
        return $this->apiLogs;
    }

    private function assertValidOpenRequest(HuifuAccountRequestDto $dto): void
    {
        if (trim($dto->subjectName) === '') {
            throw new InvalidArgumentException('Huifu subject name is required.');
        }

        if (! in_array($dto->subjectType, ['merchant', 'person'], true)) {
            throw new InvalidArgumentException('Huifu subject type must be merchant or person.');
        }

        if (trim($dto->merchantNo) === '') {
            throw new InvalidArgumentException('Huifu merchant no is required.');
        }
    }

    /**
     * @param array<string, mixed> $channelResult
     */
    private function logApi(string $action, string $accountNo, array $channelResult): void
    {
        $this->apiLogs[] = [
            'action' => $action,
            'account_no' => $accountNo,
            'channel_type' => 'huifu',
            'resp_code' => $channelResult['channel_resp_code'] ?? null,
            'resp_desc' => $channelResult['channel_resp_desc'] ?? null,
        ];
    }
}
