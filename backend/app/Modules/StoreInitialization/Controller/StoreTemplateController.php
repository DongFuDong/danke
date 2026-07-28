<?php

declare(strict_types=1);

namespace App\Modules\StoreInitialization\Controller;

use App\Http\Controllers\Controller;
use App\Modules\StoreInitialization\Application\Services\StoreTemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreTemplateController extends Controller
{
    public function __construct(
        private readonly StoreTemplateService $storeTemplateService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->storeTemplateService->index($request->query())
        );
    }

    public function show(int $templateId): JsonResponse
    {
        return response()->json(
            $this->storeTemplateService->show($templateId)
        );
    }
}
