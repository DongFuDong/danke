<?php

declare(strict_types=1);

namespace App\Modules\Discount\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Discount\Application\Services\AdminDiscountRuleService;
use App\Modules\Discount\Application\Services\DiscountCenter;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class DiscountRuleController extends Controller
{
    public function __construct(
        private readonly DiscountCenter $discountCenter,
        private readonly AdminDiscountRuleService $adminDiscountRuleService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success($this->adminDiscountRuleService->index($request->query()));
    }

    public function show(int $templateId): JsonResponse
    {
        try {
            return ApiResponse::success($this->adminDiscountRuleService->show($templateId));
        } catch (RuntimeException $exception) {
            return ApiResponse::error(160404, $exception->getMessage(), Response::HTTP_NOT_FOUND);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), $this->rules())->validate();

        try {
            return ApiResponse::success(
                $this->adminDiscountRuleService->store($validated),
                'discount rule saved',
                201,
            );
        } catch (RuntimeException $exception) {
            return ApiResponse::error(160422, $exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(int $templateId, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), $this->rules())->validate();

        try {
            return ApiResponse::success(
                $this->adminDiscountRuleService->update($templateId, $validated),
                'discount rule updated',
            );
        } catch (RuntimeException $exception) {
            return ApiResponse::error(160422, $exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function overview(): JsonResponse
    {
        return ApiResponse::success(array_merge(
            $this->discountCenter->overview(),
            $this->adminDiscountRuleService->overview(),
        ));
    }

    public function usageLogs(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'template_id' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ])->validate();

        return ApiResponse::success(
            $this->adminDiscountRuleService->usageLogs(
                $validated['template_id'] ?? null,
                (int) ($validated['limit'] ?? 50),
            )
        );
    }

    public function writeoffLogs(Request $request): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'template_id' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ])->validate();

        return ApiResponse::success(
            $this->adminDiscountRuleService->writeoffLogs(
                $validated['template_id'] ?? null,
                (int) ($validated['limit'] ?? 50),
            )
        );
    }

    public function anomalies(Request $request): JsonResponse
    {
        return ApiResponse::success($this->adminDiscountRuleService->anomalies($request->query()));
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(): array
    {
        return [
            'template_no' => ['nullable', 'string', 'max:64'],
            'benefit_type' => ['required', 'string', Rule::in(['member_card', 'time_card', 'coupon', 'third_party_coupon'])],
            'name' => ['required', 'string', 'max:128'],
            'status' => ['nullable', 'string', Rule::in(['draft', 'active', 'disabled'])],
            'stock_total' => ['nullable', 'integer', 'min:0'],
            'stock_used' => ['nullable', 'integer', 'min:0'],
            'claim_limit_per_user' => ['nullable', 'integer', 'min:0'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'legacy_card_id' => ['nullable', 'integer', 'min:1'],
            'rule_snapshot' => ['nullable', 'array'],
            'rule_snapshot.claim_window' => ['nullable', 'array'],
            'rule_snapshot.claim_window.mode' => ['nullable', 'string', 'max:32'],
            'rule_snapshot.claim_window.start_at' => ['nullable', 'date'],
            'rule_snapshot.claim_window.end_at' => ['nullable', 'date', 'after_or_equal:rule_snapshot.claim_window.start_at'],
            'rule_snapshot.claim_window.weekdays' => ['nullable', 'array'],
            'rule_snapshot.claim_window.daily_ranges' => ['nullable', 'array'],
            'rule_snapshot.claim_window.holiday_policy' => ['nullable', 'string', 'max:32'],
            'rule_snapshot.reservation_window' => ['nullable', 'array'],
            'rule_snapshot.reservation_window.mode' => ['nullable', 'string', 'max:32'],
            'rule_snapshot.reservation_window.start_at' => ['nullable', 'date'],
            'rule_snapshot.reservation_window.end_at' => ['nullable', 'date', 'after_or_equal:rule_snapshot.reservation_window.start_at'],
            'rule_snapshot.reservation_window.weekdays' => ['nullable', 'array'],
            'rule_snapshot.reservation_window.daily_ranges' => ['nullable', 'array'],
            'rule_snapshot.reservation_window.holiday_policy' => ['nullable', 'string', 'max:32'],
            'rule_snapshot.applicable_store_ids' => ['nullable', 'array'],
            'rule_snapshot.applicable_store_ids.*' => ['integer', 'min:1'],
            'rule_snapshot.applicable_room_type_ids' => ['nullable', 'array'],
            'rule_snapshot.applicable_room_type_ids.*' => ['integer', 'min:1'],
            'rule_snapshot.usage_time_ranges' => ['nullable', 'array'],
            'rule_snapshot.claim_channels' => ['nullable', 'array'],
            'rule_snapshot.claim_channels.*' => ['string', 'max:64'],
            'rule_snapshot.writeoff_policy' => ['nullable', 'array'],
            'rule_snapshot.third_party_mapping' => ['nullable', 'array'],
            'rule_snapshot.third_party_mapping.channel_type' => ['nullable', 'string', 'max:32'],
            'rule_snapshot.third_party_mapping.external_product_id' => ['nullable', 'string', 'max:128'],
            'rule_snapshot.third_party_mapping.external_sku_id' => ['nullable', 'string', 'max:128'],
            'rule_snapshot.third_party_mapping.mapped_store_ids' => ['nullable', 'array'],
            'rule_snapshot.third_party_mapping.mapped_store_ids.*' => ['integer', 'min:1'],
            'rule_snapshot.third_party_mapping.mapped_goods_codes' => ['nullable', 'array'],
            'rule_snapshot.third_party_mapping.mapped_goods_codes.*' => ['string', 'max:128'],
            'rule_snapshot.third_party_mapping.settlement_mode' => ['nullable', 'string', 'max:32'],
        ];
    }
}
