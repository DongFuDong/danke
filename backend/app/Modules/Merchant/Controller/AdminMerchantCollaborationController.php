<?php

declare(strict_types=1);

namespace App\Modules\Merchant\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Merchant\Application\Services\AdminMerchantCollaborationService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminMerchantCollaborationController extends Controller
{
    public function __construct(
        private readonly AdminMerchantCollaborationService $service,
    ) {
    }

    public function overview(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->overview($request->query()));
    }

    public function cleaners(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->cleaners($request->query()));
    }

    public function cleaningTasks(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->cleaningTasks($request->query()));
    }

    public function recoveryFlows(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->recoveryFlows($request->query()));
    }

    public function issues(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->issues($request->query()));
    }

    public function createIssue(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'store_id' => ['nullable', 'integer', 'min:1'],
            'room_id' => ['nullable', 'integer', 'min:1'],
            'merchant_user_id' => ['nullable', 'integer', 'min:1'],
            'assigned_cleaner_user_id' => ['nullable', 'integer', 'min:1'],
            'order_no' => ['nullable', 'string', 'max:64'],
            'anomaly_type' => ['required', 'string', 'max:64'],
            'severity' => ['nullable', 'string', 'max:32'],
            'title' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'max:32'],
            'latest_follow_up' => ['nullable', 'string'],
        ])->validate();

        return ApiResponse::success(
            $this->service->createIssue($validated, $this->adminOperator($request)),
            'issue ticket created',
            201
        );
    }

    public function followUpIssue(string $ticketNo, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'follow_up' => ['required', 'string'],
            'status' => ['nullable', 'string', 'max:32'],
        ])->validate();

        return ApiResponse::success(
            $this->service->followUpIssue($ticketNo, $validated, $this->adminOperator($request)),
            'issue ticket follow-up saved'
        );
    }

    public function resolveIssue(string $ticketNo, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'resolution_summary' => ['required', 'string'],
            'follow_up' => ['nullable', 'string'],
        ])->validate();

        return ApiResponse::success(
            $this->service->resolveIssue($ticketNo, $validated, $this->adminOperator($request)),
            'issue ticket resolved'
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function adminOperator(Request $request): array
    {
        $account = $request->attributes->get('admin_account');

        return is_array($account) ? $account : [];
    }
}
