<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application\Services;

use App\Modules\ShareCenter\Application\Services\ShareLinkService;
use App\Modules\ShareCenter\Application\Services\ShareVisitorService;

class BookingShareService
{
    public function __construct(
        private readonly ?ShareLinkService $shareLinkService = null,
        private readonly ?ShareVisitorService $shareVisitorService = null,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createShareLink(string $reservationNo, array $payload = []): array
    {
        return $this->shareLinkService()->createLink('booking', $reservationNo, $payload + [
            'resource_type' => 'booking',
            'resource_no' => $reservationNo,
        ]) + [
            'service' => self::class,
            'reservation_no' => $reservationNo,
            'delegates_to' => 'ShareCenter',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function listVisitors(string $reservationNo): array
    {
        return $this->shareVisitorService()->listVisitors($reservationNo, []) + [
            'service' => self::class,
            'reservation_no' => $reservationNo,
            'delegates_to' => 'ShareCenter',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function revokeVisitor(string $reservationNo, string $visitorId): array
    {
        return [
            'service' => self::class,
            'action' => 'revoke_share_visitor',
            'status' => 'placeholder',
            'reservation_no' => $reservationNo,
            'visitor_id' => $visitorId,
            'delegates_to' => 'ShareCenter',
            'message' => 'Booking share visitor revoke skeleton is ready through ShareCenter.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        return [
            'service' => self::class,
            'responsibility' => 'Reservation-side share facade only; share truth stays outside BookingCenter.',
        ];
    }

    private function shareLinkService(): ShareLinkService
    {
        return $this->shareLinkService ?? new ShareLinkService();
    }

    private function shareVisitorService(): ShareVisitorService
    {
        return $this->shareVisitorService ?? new ShareVisitorService();
    }
}
