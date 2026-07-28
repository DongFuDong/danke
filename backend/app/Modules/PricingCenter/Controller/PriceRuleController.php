<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Controller;

use App\Http\Controllers\Controller;
use App\Modules\PricingCenter\Application\Services\PriceRuleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PriceRuleController extends Controller
{
    public function __construct(
        private readonly PriceRuleService $priceRuleService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'module' => 'PricingCenter',
            'scene' => 'price-rule.index',
            'status' => 'placeholder',
            'filters' => $request->query(),
            'supported_scopes' => $this->priceRuleService->supportedScopes(),
            'message' => 'Pricing rules should be managed through PriceRuleService.',
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        return response()->json([
            'module' => 'PricingCenter',
            'scene' => 'price-rule.update',
            'status' => 'placeholder',
            'payload' => $request->all(),
            'supported_scopes' => $this->priceRuleService->supportedScopes(),
            'message' => 'Pricing rule write entry is reserved for PriceRuleService.',
        ]);
    }
}
