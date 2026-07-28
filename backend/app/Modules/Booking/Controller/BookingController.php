<?php

declare(strict_types=1);

namespace App\Modules\Booking\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Application\Services\BookingApplicationService;
use Illuminate\Http\JsonResponse;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingApplicationService $bookingApplicationService
    ) {
    }

    public function overview(): JsonResponse
    {
        return response()->json(
            $this->bookingApplicationService->overview()
        );
    }
}
