<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\DTO\PaymentReplayRequestDto;

class PaymentCallbackReplayService
{
    public function __construct(
        private readonly PaymentCallbackSyncService $syncService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function replay(PaymentReplayRequestDto $request): array
    {
        $result = $this->syncService->syncAsyncResult($request);
        $result['action'] = 'replay_success_event';

        return $result;
    }
}
