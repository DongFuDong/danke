<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Reconciliation\Application\Services\AlertAnalysisRuleEngine;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalysisAlertController extends Controller
{
    public function __construct(
        private readonly AlertAnalysisRuleEngine $alertAnalysisRuleEngine,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->alertAnalysisRuleEngine->evaluate(
                $request->input('rules', []),
                $request->input('facts', []),
            )
        );
    }
}
