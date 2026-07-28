<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

use App\Modules\Order\Domain\Events\OrderRenewed;
use App\Modules\Order\Domain\Events\OrderStarted;

class FakeDeviceCommandService
{
    public function __construct(
        private readonly bool $failStart = false,
        private readonly bool $failRenew = false,
        private readonly bool $failPreOpen = false,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function openForOrderStarted(OrderStarted $event): array
    {
        return $this->result(
            action: 'device_open',
            businessNo: $event->orderNo,
            successful: ! $this->failStart,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function extendForOrderRenewed(OrderRenewed $event): array
    {
        return $this->result(
            action: 'device_extend',
            businessNo: $event->orderNo,
            successful: ! $this->failRenew,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function preOpenAirconForOrderStarted(OrderStarted $event): array
    {
        return $this->result(
            action: 'device_pre_open_aircon',
            businessNo: $event->orderNo,
            successful: ! $this->failPreOpen,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function result(string $action, string $businessNo, bool $successful): array
    {
        return [
            'successful' => $successful,
            'action' => $action,
            'command_no' => sprintf('%s:%s', $action, $businessNo),
            'message' => $successful ? 'Fake device command accepted.' : 'Fake device command failed.',
        ];
    }
}
