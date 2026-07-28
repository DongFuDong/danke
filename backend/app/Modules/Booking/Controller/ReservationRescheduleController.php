<?php

declare(strict_types=1);

namespace App\Modules\Booking\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Application\Services\BookingRescheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationRescheduleController extends Controller
{
    public function __construct(
        private readonly BookingRescheduleService $bookingRescheduleService,
    ) {
    }

    public function preview(string $reservationNo, Request $request): JsonResponse
    {
        return response()->json(
            $this->bookingRescheduleService->previewReschedule($reservationNo, $request->all())
        );
    }

    public function store(string $reservationNo, Request $request): JsonResponse
    {
        return response()->json(
            $this->bookingRescheduleService->confirmReschedule($reservationNo, $request->all())
        );
    }
}
