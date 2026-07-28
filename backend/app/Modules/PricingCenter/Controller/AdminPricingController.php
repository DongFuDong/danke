<?php

declare(strict_types=1);

namespace App\Modules\PricingCenter\Controller;

use App\Http\Controllers\Controller;
use App\Modules\PricingCenter\Application\Services\AdminPricingService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class AdminPricingController extends Controller
{
    public function __construct(
        private readonly AdminPricingService $adminPricingService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success($this->adminPricingService->index($request->query()));
    }

    public function show(int $ruleId): JsonResponse
    {
        return ApiResponse::success($this->adminPricingService->show($ruleId));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), $this->rules())->validate();

        try {
            return ApiResponse::success($this->adminPricingService->store($validated), 'price rule saved', 201);
        } catch (RuntimeException $exception) {
            return ApiResponse::error(150401, $exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(int $ruleId, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), $this->rules())->validate();

        try {
            return ApiResponse::success($this->adminPricingService->update($ruleId, $validated), 'price rule updated');
        } catch (RuntimeException $exception) {
            return ApiResponse::error(150401, $exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function validateRules(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'price_rule' => ['required', 'array'],
            'segments' => ['nullable', 'array'],
            'package_prices' => ['nullable', 'array'],
            'deposit_rules' => ['nullable', 'array'],
            'special_day_prices' => ['nullable', 'array'],
            'ignore_rule_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success($this->adminPricingService->validateDraft($validated));
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'store_id' => ['required', 'integer', 'min:1'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'room_id' => ['nullable', 'integer', 'min:1'],
            'business_type' => ['nullable', 'string', 'max:32'],
            'start_at' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'selected_package_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        try {
            return ApiResponse::success($this->adminPricingService->preview($validated));
        } catch (RuntimeException $exception) {
            return ApiResponse::error(150402, $exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function publish(int $ruleId): JsonResponse
    {
        return ApiResponse::success($this->adminPricingService->publish($ruleId), 'price rule published');
    }

    /**
     * @return array<string, list<\Illuminate\Contracts\Validation\ValidationRule|array|string>>
     */
    private function rules(): array
    {
        return [
            'price_rule' => ['required', 'array'],
            'price_rule.rule_no' => ['nullable', 'string', 'max:64'],
            'price_rule.scope_type' => ['required', 'string', Rule::in(['store', 'category', 'room'])],
            'price_rule.store_id' => ['nullable', 'integer', 'min:1'],
            'price_rule.category_id' => ['nullable', 'integer', 'min:1'],
            'price_rule.room_id' => ['nullable', 'integer', 'min:1'],
            'price_rule.business_type' => ['nullable', 'string', 'max:32'],
            'price_rule.version' => ['nullable', 'integer', 'min:1'],
            'price_rule.effective_from' => ['nullable', 'date'],
            'price_rule.effective_to' => ['nullable', 'date'],
            'price_rule.enabled' => ['nullable', 'boolean'],
            'price_rule.priority' => ['nullable', 'integer', 'min:0'],
            'price_rule.meta' => ['nullable', 'array'],
            'segments' => ['required', 'array', 'min:1'],
            'segments.*.start_time' => ['required', 'date_format:H:i:s'],
            'segments.*.end_time' => ['required', 'date_format:H:i:s'],
            'segments.*.duration_seconds' => ['nullable', 'integer', 'min:0'],
            'segments.*.hourly_price' => ['required', 'numeric', 'min:0'],
            'segments.*.price_per_second_cent' => ['nullable', 'numeric', 'min:0'],
            'segments.*.deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'segments.*.minimum_charge_amount' => ['nullable', 'numeric', 'min:0'],
            'segments.*.minimum_charge_duration_seconds' => ['nullable', 'integer', 'min:0'],
            'segments.*.waiver_duration_minutes' => ['nullable', 'array'],
            'segments.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'segments.*.meta' => ['nullable', 'array'],
            'deposit_rules' => ['nullable', 'array'],
            'deposit_rules.*.deposit_amount' => ['required_with:deposit_rules', 'numeric', 'min:0'],
            'deposit_rules.*.deposit_mode' => ['nullable', 'string', 'max:32'],
            'deposit_rules.*.waiver_duration_minutes' => ['nullable', 'array'],
            'deposit_rules.*.waiver_package_ids' => ['nullable', 'array'],
            'package_prices' => ['nullable', 'array'],
            'package_prices.*.plan_name' => ['required_with:package_prices', 'string', 'max:128'],
            'package_prices.*.duration_minutes' => ['required_with:package_prices', 'integer', 'min:1'],
            'package_prices.*.sale_price' => ['required_with:package_prices', 'numeric', 'min:0'],
            'special_day_prices' => ['nullable', 'array'],
            'special_day_prices.*.rule_type' => ['required_with:special_day_prices', 'string', Rule::in(['weekday', 'month_day', 'calendar_date'])],
            'special_day_prices.*.rule_value' => ['required_with:special_day_prices', 'string', 'max:64'],
            'special_day_prices.*.override_base_duration_minutes' => ['nullable', 'integer', 'min:1'],
            'special_day_prices.*.override_base_price' => ['nullable', 'numeric', 'min:0'],
            'special_day_prices.*.override_over_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
