<?php

declare(strict_types=1);

namespace App\Modules\Booking\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Application\Services\BookingCenter;
use App\Modules\Booking\Application\Services\BookingQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(
        private readonly BookingCenter $bookingCenter,
        private readonly BookingQueryService $bookingQueryService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->bookingQueryService->listReservations($request->query())
        );
    }

    public function show(string $reservationNo): JsonResponse
    {
        return response()->json(
            $this->bookingQueryService->getReservationDetail($reservationNo)
        );
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(
            $this->bookingCenter->createReservation($request->all())
        );
    }

    public function cancel(string $reservationNo, Request $request): JsonResponse
    {
        return response()->json(
            $this->bookingCenter->cancelReservation($reservationNo, $request->all())
        );
    }
}
