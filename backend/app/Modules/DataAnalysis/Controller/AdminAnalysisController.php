<?php

declare(strict_types=1);

namespace App\Modules\DataAnalysis\Controller;

use App\Http\Controllers\Controller;
use App\Modules\DataAnalysis\Application\Services\AdminAnalysisOverviewService;
use App\Shared\Support\ApiResponse;
use App\Shared\Support\LegacyAdminPreviewRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminAnalysisController extends Controller
{
    public function __construct(
        private readonly AdminAnalysisOverviewService $adminAnalysisOverviewService,
        private readonly LegacyAdminPreviewRepository $legacyAdminPreviewRepository,
    ) {
    }

    public function overview(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'stat_date' => ['nullable', 'date'],
            'days' => ['nullable', 'integer', 'min:1', 'max:30'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success($this->adminAnalysisOverviewService->overview($validated));
    }

    public function healthStores(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'stat_date' => ['nullable', 'date'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'score_min' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'score_max' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:100'],
        ])->validate();

        return ApiResponse::success($this->legacyAdminPreviewRepository->listStoreHealth($validated));
    }
}
