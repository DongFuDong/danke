<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

use App\Modules\Settlement\Infrastructure\Gateways\HuifuChannelGateway;
use InvalidArgumentException;

class HuifuAccountSyncService
{
    public function __construct(
        private readonly HuifuAccountApplicationService $accountApplicationService,
        private readonly HuifuChannelGateway $huifuChannelGateway,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function syncStatus(string $accountNo): array
    {
        $account = $this->accountApplicationService->findAccount($accountNo);

        if ($account === null) {
            throw new InvalidArgumentException('Huifu account does not exist.');
        }

        $channelResult = $this->huifuChannelGateway->syncAccountStatus($accountNo);

        return [
            'account_no' => $accountNo,
            'system_status' => $account['status'],
            'channel_status' => $channelResult['status'],
            'channel_result' => $channelResult,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function syncBalance(string $accountNo): array
    {
        $account = $this->accountApplicationService->findAccount($accountNo);

        if ($account === null) {
            throw new InvalidArgumentException('Huifu account does not exist.');
        }

        $channelResult = $this->huifuChannelGateway->syncChannelBalance($accountNo);

        return [
            'account_no' => $accountNo,
            'system_status' => $account['status'],
            'channel_result' => $channelResult,
        ];
    }
}
