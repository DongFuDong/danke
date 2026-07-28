<?php

declare(strict_types=1);

namespace App\Modules\Franchisee\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Franchisee\Application\Services\FranchiseeApplicationService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class FranchiseeController extends Controller
{
    public function __construct(
        private readonly FranchiseeApplicationService $franchiseeApplicationService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success($this->franchiseeApplicationService->index($request->query()));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), $this->upsertRules())->validate();

        return ApiResponse::success(
            $this->franchiseeApplicationService->store($validated),
            'franchisee created',
            201
        );
    }

    public function show(int $franchiseeId): JsonResponse
    {
        return ApiResponse::success($this->franchiseeApplicationService->show($franchiseeId));
    }

    public function stores(int $franchiseeId): JsonResponse
    {
        return ApiResponse::success($this->franchiseeApplicationService->stores($franchiseeId));
    }

    public function financeSummary(int $franchiseeId): JsonResponse
    {
        return ApiResponse::success($this->franchiseeApplicationService->financeSummary($franchiseeId));
    }

    public function revenueSharing(int $franchiseeId): JsonResponse
    {
        return ApiResponse::success($this->franchiseeApplicationService->revenueSharing($franchiseeId));
    }

    public function updateRevenueSharing(Request $request, int $franchiseeId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'rule_name' => ['nullable', 'string', 'max:128'],
            'description' => ['nullable', 'string', 'max:1000'],
            'settlement_base_mode' => ['nullable', 'string', 'max:64'],
            'include_principal_balance_flag' => ['nullable', 'boolean'],
            'include_gift_balance_flag' => ['nullable', 'boolean'],
            'include_third_party_subsidy_flag' => ['nullable', 'boolean'],
            'platform_rate' => ['nullable'],
            'franchisee_rate' => ['nullable'],
            'agent_rate' => ['nullable'],
            'withdraw_fee_ratio' => ['nullable'],
            'agent_withdraw_fee_ratio' => ['nullable'],
            'operator_user_id' => ['nullable', 'integer', 'min:1'],
            'remark' => ['nullable', 'string', 'max:255'],
        ])->validate();

        return ApiResponse::success(
            $this->franchiseeApplicationService->updateRevenueSharing($franchiseeId, $validated),
            'franchisee revenue sharing updated'
        );
    }

    public function operationLogs(int $franchiseeId): JsonResponse
    {
        return ApiResponse::success($this->franchiseeApplicationService->operationLogs($franchiseeId));
    }

    public function update(Request $request, int $franchiseeId): JsonResponse
    {
        $validated = Validator::make($request->all(), $this->upsertRules())->validate();

        return ApiResponse::success(
            $this->franchiseeApplicationService->update($franchiseeId, $validated),
            'franchisee updated'
        );
    }

    public function changeStatus(Request $request, int $franchiseeId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'status' => ['required', 'string', Rule::in(['active', 'frozen'])],
            'reason' => ['nullable', 'string', 'max:255'],
            'operator_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success(
            $this->franchiseeApplicationService->changeStatus($franchiseeId, $validated),
            'franchisee status updated'
        );
    }

    /**
     * @return array<string, list<\Illuminate\Contracts\Validation\ValidationRule|array|string>>
     */
    private function upsertRules(): array
    {
        return [
            'legacy_com_id' => ['nullable', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:128'],
            'status' => ['nullable', 'string', Rule::in(['draft', 'active', 'frozen', 'expired', 'terminated'])],
            'parent_franchisee_id' => ['nullable', 'integer', 'min:1'],
            'contact_name' => ['nullable', 'string', 'max:64'],
            'contact_mobile' => ['nullable', 'string', 'max:32'],
            'settlement_subject_name' => ['nullable', 'string', 'max:128'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
