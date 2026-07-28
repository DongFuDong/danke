<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Application\Services;

use App\Modules\Settlement\Domain\DTO\SettlementReconcileDiffDto;

class SettlementChannelReconcileService
{
    public function __construct(
        private readonly SettlementWalletService $settlementWalletService,
        private readonly HuifuAccountSyncService $huifuAccountSyncService,
    ) {
    }

    public function compareBalance(int $franchiseeId, string $walletType, string $huifuAccountNo): SettlementReconcileDiffDto
    {
        $snapshot = $this->settlementWalletService->snapshot($franchiseeId, $walletType) ?? [
            'available_balance' => '0.00',
        ];
        $channelResult = $this->huifuAccountSyncService->syncBalance($huifuAccountNo);
        $systemBalance = (string) ($snapshot['available_balance'] ?? '0.00');
        $channelBalance = (string) ($channelResult['channel_result']['available_balance'] ?? '0.00');
        $differenceCents = $this->toCents($systemBalance) - $this->toCents($channelBalance);

        return new SettlementReconcileDiffDto(
            franchiseeId: $franchiseeId,
            walletType: $walletType,
            systemBalance: $systemBalance,
            channelBalance: $channelBalance,
            differenceAmount: $this->formatAmount($differenceCents),
            needsAlert: $differenceCents !== 0,
            message: $differenceCents === 0
                ? 'System settlement balance matches channel balance.'
                : 'System settlement balance differs from Huifu channel balance and needs manual attention.',
        );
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
