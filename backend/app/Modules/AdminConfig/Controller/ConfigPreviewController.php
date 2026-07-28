<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Controller;

use App\Http\Controllers\Controller;
use App\Modules\AdminConfig\Application\Services\ConfigPreviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConfigPreviewController extends Controller
{
    public function __construct(
        private readonly ConfigPreviewService $configPreviewService,
    ) {
    }

    public function preview(Request $request): JsonResponse
    {
        return response()->json(
            $this->configPreviewService->preview($request->all())
        );
    }
}
