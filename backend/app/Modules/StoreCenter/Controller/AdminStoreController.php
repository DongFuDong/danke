<?php

declare(strict_types=1);

namespace App\Modules\StoreCenter\Controller;

use App\Http\Controllers\Controller;
use App\Modules\StoreCenter\Application\Services\StoreApplicationService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminStoreController extends Controller
{
    public function __construct(
        private readonly StoreApplicationService $storeApplicationService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success($this->storeApplicationService->adminIndex($request->query()));
    }

    public function show(int $storeId): JsonResponse
    {
        return ApiResponse::success($this->storeApplicationService->adminShow($storeId));
    }

    public function overview360(int $storeId): JsonResponse
    {
        return ApiResponse::success($this->storeApplicationService->adminOverview360($storeId));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), $this->storeRules())->validate();

        return ApiResponse::success(
            $this->storeApplicationService->adminStore($validated),
            'store created',
            201
        );
    }

    public function update(Request $request, int $storeId): JsonResponse
    {
        $validated = Validator::make($request->all(), $this->storeRules())->validate();

        return ApiResponse::success(
            $this->storeApplicationService->adminUpdate($storeId, $validated),
            'store updated'
        );
    }

    public function changeStatus(Request $request, int $storeId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'status' => ['required', 'string', Rule::in(['active', 'paused'])],
            'reason' => ['nullable', 'string', 'max:255'],
            'operator_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success(
            $this->storeApplicationService->adminChangeStatus($storeId, $validated),
            'store status updated'
        );
    }

    public function businessHours(int $storeId): JsonResponse
    {
        return ApiResponse::success($this->storeApplicationService->businessHours($storeId));
    }

    public function updateBusinessHours(Request $request, int $storeId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'business_hours' => ['required', 'array', 'min:1'],
            'business_hours.*.business_type' => ['required', 'string', 'max:32'],
            'business_hours.*.weekday' => ['nullable', 'integer', 'min:0', 'max:6'],
            'business_hours.*.enabled' => ['required', 'boolean'],
            'business_hours.*.start_time' => ['nullable', 'date_format:H:i:s'],
            'business_hours.*.end_time' => ['nullable', 'date_format:H:i:s'],
            'business_hours.*.cross_day' => ['required', 'boolean'],
        ])->validate();

        return ApiResponse::success(
            $this->storeApplicationService->updateBusinessHours($storeId, $validated['business_hours']),
            'store business hours updated'
        );
    }

    public function featureFlags(int $storeId): JsonResponse
    {
        return ApiResponse::success($this->storeApplicationService->featureFlags($storeId));
    }

    public function updateFeatureFlags(Request $request, int $storeId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'feature_flags' => ['required', 'array'],
            'feature_flags.*.business_type' => ['required', 'string', 'max:32'],
            'feature_flags.*.feature_code' => ['required', 'string', 'max:64'],
            'feature_flags.*.enabled' => ['required', 'boolean'],
            'feature_flags.*.source' => ['nullable', 'string', 'max:32'],
            'feature_flags.*.meta' => ['nullable', 'array'],
        ])->validate();

        return ApiResponse::success(
            $this->storeApplicationService->updateFeatureFlags($storeId, $validated['feature_flags']),
            'store feature flags updated'
        );
    }

    public function images(int $storeId): JsonResponse
    {
        return ApiResponse::success($this->storeApplicationService->images($storeId));
    }

    public function updateImages(Request $request, int $storeId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'images' => ['required', 'array'],
            'images.*.id' => ['nullable', 'integer', 'min:1'],
            'images.*.business_type' => ['nullable', 'string', 'max:32'],
            'images.*.image_type' => ['required', 'string', 'max:32'],
            'images.*.image_url' => ['required', 'string', 'max:2000'],
            'images.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'images.*.is_cover' => ['nullable', 'boolean'],
            'images.*.meta' => ['nullable', 'array'],
        ])->validate();

        return ApiResponse::success(
            $this->storeApplicationService->updateImages($storeId, $validated['images']),
            'store images updated'
        );
    }

    public function wifiInfo(int $storeId): JsonResponse
    {
        return ApiResponse::success($this->storeApplicationService->wifiInfo($storeId));
    }

    public function updateWifiInfo(Request $request, int $storeId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'wifi_name' => ['nullable', 'string', 'max:128'],
            'wifi_password' => ['nullable', 'string', 'max:128'],
            'wifi_notice' => ['nullable', 'string', 'max:255'],
        ])->validate();

        return ApiResponse::success(
            $this->storeApplicationService->updateWifiInfo($storeId, $validated),
            'store wifi info updated'
        );
    }

    public function thirdPartyBindings(int $storeId): JsonResponse
    {
        return ApiResponse::success($this->storeApplicationService->thirdPartyBindings($storeId));
    }

    public function updateThirdPartyBindings(Request $request, int $storeId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'bindings' => ['required', 'array'],
            'bindings.*.id' => ['nullable', 'integer', 'min:1'],
            'bindings.*.channel' => ['required', 'string', 'max:32'],
            'bindings.*.business_type' => ['nullable', 'string', 'max:32'],
            'bindings.*.binding_status' => ['required', 'string', Rule::in(['draft', 'active', 'paused', 'unbound'])],
            'bindings.*.external_store_id' => ['nullable', 'string', 'max:128'],
            'bindings.*.external_shop_id' => ['nullable', 'string', 'max:128'],
            'bindings.*.external_org_id' => ['nullable', 'string', 'max:128'],
            'bindings.*.payload' => ['nullable', 'array'],
        ])->validate();

        return ApiResponse::success(
            $this->storeApplicationService->updateThirdPartyBindings($storeId, $validated['bindings']),
            'store third party bindings updated'
        );
    }

    public function groupBuyingSettings(int $storeId): JsonResponse
    {
        return ApiResponse::success($this->storeApplicationService->groupBuyingSettings($storeId));
    }

    public function updateGroupBuyingSettings(Request $request, int $storeId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'platform_group_buying' => ['required', 'array'],
            'platform_group_buying.enabled' => ['required', 'boolean'],
            'platform_group_buying.sale_status' => ['required', 'string', Rule::in(['draft', 'active', 'paused'])],
            'platform_group_buying.display_name' => ['nullable', 'string', 'max:128'],
            'platform_group_buying.product_title' => ['nullable', 'string', 'max:255'],
            'platform_group_buying.booking_notice' => ['nullable', 'string', 'max:500'],
            'platform_group_buying.applicable_business_types' => ['nullable', 'array'],
            'platform_group_buying.applicable_business_types.*' => ['string', 'max:32'],
            'platform_group_buying.support_reservation' => ['required', 'boolean'],
            'platform_group_buying.support_walk_in' => ['required', 'boolean'],
            'platform_group_buying.support_renewal' => ['required', 'boolean'],
            'platform_group_buying.support_refund_sync' => ['required', 'boolean'],
            'third_party_group_buying' => ['required', 'array'],
            'third_party_group_buying.enabled' => ['required', 'boolean'],
            'third_party_group_buying.auto_sync_inventory' => ['required', 'boolean'],
            'third_party_group_buying.auto_sync_writeoff' => ['required', 'boolean'],
            'third_party_group_buying.channels' => ['required', 'array'],
            'third_party_group_buying.channels.*.channel' => ['required', 'string', 'max:32'],
            'third_party_group_buying.channels.*.channel_label' => ['nullable', 'string', 'max:64'],
            'third_party_group_buying.channels.*.enabled' => ['required', 'boolean'],
            'third_party_group_buying.channels.*.binding_status' => ['required', 'string', Rule::in(['draft', 'active', 'paused', 'unbound'])],
            'third_party_group_buying.channels.*.external_store_id' => ['nullable', 'string', 'max:128'],
            'third_party_group_buying.channels.*.external_product_id' => ['nullable', 'string', 'max:128'],
            'third_party_group_buying.channels.*.external_sku_id' => ['nullable', 'string', 'max:128'],
            'third_party_group_buying.channels.*.verify_mode' => ['required', 'string', Rule::in(['manual', 'auto'])],
            'third_party_group_buying.channels.*.settlement_mode' => ['required', 'string', Rule::in(['channel_direct', 'merchant_settlement'])],
            'third_party_group_buying.channels.*.remarks' => ['nullable', 'string', 'max:255'],
        ])->validate();

        return ApiResponse::success(
            $this->storeApplicationService->updateGroupBuyingSettings($storeId, $validated),
            'store group buying settings updated'
        );
    }

    public function groupBuyingOperations(int $storeId): JsonResponse
    {
        return ApiResponse::success($this->storeApplicationService->groupBuyingOperations($storeId));
    }

    public function importLegacyGroupBuying(int $storeId): JsonResponse
    {
        return ApiResponse::success(
            $this->storeApplicationService->importLegacyGroupBuyingData($storeId),
            'legacy group buying imported'
        );
    }

    /**
     * @return array<string, list<\Illuminate\Contracts\Validation\ValidationRule|array|string>>
     */
    private function storeRules(): array
    {
        return [
            'legacy_store_id' => ['nullable', 'integer', 'min:1'],
            'franchisee_id' => ['required', 'integer', 'min:1'],
            'code' => ['nullable', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:128'],
            'display_name' => ['nullable', 'string', 'max:128'],
            'short_name' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'string', Rule::in(['draft', 'preparing', 'active', 'maintenance', 'paused', 'closed'])],
            'open_status' => ['nullable', 'string', Rule::in(['open', 'closed', 'suspended'])],
            'primary_business_type' => ['nullable', 'string', 'max:32'],
            'store_types' => ['nullable', 'array'],
            'store_types.*' => ['string', 'max:32'],
            'contact_name' => ['nullable', 'string', 'max:64'],
            'contact_mobile' => ['nullable', 'string', 'max:32'],
            'service_phone' => ['nullable', 'string', 'max:32'],
            'province' => ['nullable', 'string', 'max:64'],
            'city' => ['nullable', 'string', 'max:64'],
            'district' => ['nullable', 'string', 'max:64'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'notice' => ['nullable', 'string', 'max:2000'],
            'geo_lat' => ['nullable', 'string', 'max:32'],
            'geo_lng' => ['nullable', 'string', 'max:32'],
            'renewed_at' => ['nullable', 'date'],
            'expired_at' => ['nullable', 'date'],
            'status_reason' => ['nullable', 'string', 'max:255'],
            'operator_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
