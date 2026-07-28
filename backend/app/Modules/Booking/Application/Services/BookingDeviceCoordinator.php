<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

use App\Modules\Booking\Application\Jobs\RetryDeviceExtendCommandJob;
use App\Modules\Booking\Application\Jobs\RetryDeviceOpenCommandJob;
use App\Modules\Booking\Domain\Constants\BookingIdempotencyKey;
use App\Modules\Device\Domain\Events\DeviceCommandFailed;
use App\Modules\Order\Domain\Events\OrderRenewed;
use App\Modules\Order\Domain\Events\OrderStarted;

class BookingDeviceCoordinator
{
    public function __construct(
        private readonly ?FakeDeviceCommandService $deviceCommandService = null,
        private readonly ?BookingTransferProjectionService $projectionService = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function requestStartDevices(OrderStarted $event): array
    {
        $result = $this->deviceCommandService()->openForOrderStarted($event);

        return $this->wrapResult(
            action: 'request_start_devices',
            reservationNo: (string) ($event->context['reservation_no'] ?? ''),
            orderNo: $event->orderNo,
            idempotencyScope: BookingIdempotencyKey::DEVICE_OPEN,
            retryJob: RetryDeviceOpenCommandJob::class,
            result: $result,
            triggerEvent: OrderStarted::class,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function requestRenewDeviceTime(OrderRenewed $event): array
    {
        $result = $this->deviceCommandService()->extendForOrderRenewed($event);

        return $this->wrapResult(
            action: 'request_renew_device_time',
            reservationNo: (string) ($event->context['reservation_no'] ?? ''),
            orderNo: $event->orderNo,
            idempotencyScope: BookingIdempotencyKey::DEVICE_EXTEND,
            retryJob: RetryDeviceExtendCommandJob::class,
            result: $result,
            triggerEvent: OrderRenewed::class,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function requestPreOpenAircon(OrderStarted $event): array
    {
        $result = $this->deviceCommandService()->preOpenAirconForOrderStarted($event);

        return $this->wrapResult(
            action: 'request_pre_open_aircon',
            reservationNo: (string) ($event->context['reservation_no'] ?? ''),
            orderNo: $event->orderNo,
            idempotencyScope: BookingIdempotencyKey::DEVICE_OPEN,
            retryJob: RetryDeviceOpenCommandJob::class,
            result: $result,
            triggerEvent: OrderStarted::class,
        );
    }

    private function deviceCommandService(): FakeDeviceCommandService
    {
        return $this->deviceCommandService ?? new FakeDeviceCommandService();
    }

    /**
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private function wrapResult(
        string $action,
        string $reservationNo,
        string $orderNo,
        string $idempotencyScope,
        string $retryJob,
        array $result,
        string $triggerEvent,
    ): array {
        $deviceStatus = ($result['successful'] ?? false) ? 'SUCCEEDED' : 'FAILED';

        if ($this->projectionService !== null && $reservationNo !== '') {
            $this->projectionService->markDeviceStatus(
                $reservationNo,
                $deviceStatus,
                ['action' => $action, 'order_no' => $orderNo]
            );
        }

        return [
            'service' => self::class,
            'action' => $action,
            'trigger_event' => $triggerEvent,
            'status' => $deviceStatus,
            'idempotency_scope' => $idempotencyScope,
            'retry_job' => ($result['successful'] ?? false) ? null : $retryJob,
            'device_result' => $result,
            'translated_event' => ($result['successful'] ?? false)
                ? null
                : DeviceCommandFailed::class,
            'non_blocking' => true,
            'device_failure_does_not_block_payment_persistence' => true,
            'message' => 'BookingDeviceCoordinator only consumes OrderStarted / OrderRenewed and never blocks payment-side persistence with device failures.',
        ];
    }
}
