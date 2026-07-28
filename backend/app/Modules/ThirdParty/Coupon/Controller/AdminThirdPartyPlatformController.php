<?php

declare(strict_types=1);

namespace App\Modules\ThirdParty\Coupon\Controller;

use App\Http\Controllers\Controller;
use App\Modules\ThirdParty\Coupon\Application\Services\AdminThirdPartyPlatformService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminThirdPartyPlatformController extends Controller
{
    public function __construct(
        private readonly AdminThirdPartyPlatformService $service,
    ) {
    }

    public function overview(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->overview($this->validatedFilters($request)));
    }

    public function authorizations(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->authorizations($this->validatedFilters($request)));
    }

    public function storeMappings(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->storeMappings($this->validatedFilters($request)));
    }

    public function productMappings(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->productMappings($this->validatedFilters($request)));
    }

    public function writeoffLogs(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->writeoffLogs($this->validatedFilters($request)));
    }

    public function exceptions(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->exceptions($this->validatedFilters($request)));
    }

    public function refreshToken(string $channel): JsonResponse
    {
        return ApiResponse::success($this->service->refreshToken($channel), 'refresh token action reserved');
    }

    public function revalidateMappings(string $channel): JsonResponse
    {
        return ApiResponse::success($this->service->revalidateMappings($channel), 'mapping validation completed');
    }

    public function retryWriteoff(string $logNo): JsonResponse
    {
        return ApiResponse::success($this->service->retryWriteoff($logNo), 'retry writeoff action reserved');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedFilters(Request $request): array
    {
        return Validator::make($request->query(), [
            'channel_type' => ['nullable', 'string', 'max:32'],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'binding_status' => ['nullable', 'string', 'max:32'],
            'keyword' => ['nullable', 'string', 'max:128'],
            'successful' => ['nullable'],
            'action_type' => ['nullable', 'string', 'max:32'],
            'page' => ['nullable', 'integer', 'min:1'],
            'page_size' => ['nullable', 'integer', 'min:1', 'max:100'],
        ])->validate();
    }
}
