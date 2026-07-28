<?php

declare(strict_types=1);

namespace App\Modules\Booking\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Application\Services\BookingRenewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationRenewController extends Controller
{
    public function __construct(
        private readonly BookingRenewService $bookingRenewService,
    ) {
    }

    public function preview(string $reservationNo, Request $request): JsonResponse
    {
        return response()->json(
            $this->bookingRenewService->previewRenewal($reservationNo, $request->all())
        );
    }

    public function store(string $reservationNo, Request $request): JsonResponse
    {
        return response()->json(
            $this->bookingRenewService->createRenewal($reservationNo, $request->all())
        );
    }
}
