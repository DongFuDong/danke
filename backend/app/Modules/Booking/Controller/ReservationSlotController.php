<?php

declare(strict_types=1);

namespace App\Modules\Booking\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Application\Services\BookingCenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationSlotController extends Controller
{
    public function __construct(
        private readonly BookingCenter $bookingCenter,
    ) {
    }

    public function index(string $roomId, Request $request): JsonResponse
    {
        return response()->json(
            $this->bookingCenter->queryAvailableSlots([
                'room_id' => $roomId,
                ...$request->query(),
            ])
        );
    }
}
