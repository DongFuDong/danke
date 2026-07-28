<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Controller;

use App\Http\Controllers\Controller;
use App\Modules\PricingCenter\Application\Services\PriceCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PricePreviewController extends Controller
{
    public function __construct(
        private readonly PriceCalculator $priceCalculator,
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'module' => 'PricingCenter',
            'scene' => 'price-preview.show',
            'status' => 'placeholder',
            'requested_at' => $request->query('start_at'),
            'duration_minutes' => $request->query('duration_minutes'),
            'calculator_entry' => $this->priceCalculator->entryName(),
            'message' => 'Price preview entry is reserved for PriceCalculator.',
        ]);
    }
}
