<?php

declare(strict_types=1);

namespace App\Modules\Booking\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Application\Services\BookingShareService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationShareController extends Controller
{
    public function __construct(
        private readonly BookingShareService $bookingShareService,
    ) {
    }

    public function index(string $reservationNo): JsonResponse
    {
        return response()->json(
            $this->bookingShareService->listVisitors($reservationNo)
        );
    }

    public function store(string $reservationNo, Request $request): JsonResponse
    {
        return response()->json(
            $this->bookingShareService->createShareLink($reservationNo, $request->all())
        );
    }

    public function destroy(string $reservationNo, string $visitorId): JsonResponse
    {
        return response()->json(
            $this->bookingShareService->revokeVisitor($reservationNo, $visitorId)
        );
    }
}
