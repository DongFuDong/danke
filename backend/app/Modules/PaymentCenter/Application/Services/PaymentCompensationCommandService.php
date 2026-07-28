<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Application\Services;

use App\Modules\PaymentCenter\Domain\DTO\PaymentReconcileRequestDto;

class PaymentCompensationCommandService
{
    public function __construct(
        private readonly PaymentReconcileService $reconcileService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function manualReplay(PaymentReconcileRequestDto $request): array
    {
        $result = $this->reconcileService->queue($request);
        $result['action'] = 'manual_replay';

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function scheduledReplay(PaymentReconcileRequestDto $request): array
    {
        $result = $this->reconcileService->queue($request);
        $result['action'] = 'scheduled_replay';

        return $result;
    }
}
