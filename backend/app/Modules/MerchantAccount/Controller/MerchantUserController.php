<?php

declare(strict_types=1);

namespace App\Modules\MerchantAccount\Controller;

use App\Http\Controllers\Controller;
use App\Modules\MerchantAccount\Application\Services\MerchantUserService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MerchantUserController extends Controller
{
    public function __construct(
        private readonly MerchantUserService $merchantUserService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success($this->merchantUserService->index($request->query()));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'display_name' => ['required', 'string', 'max:128'],
            'account' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'min:6', 'max:64'],
            'mobile' => ['nullable', 'string', 'max:32'],
            'status' => ['nullable', 'string', Rule::in(['active', 'disabled', 'draft'])],
            'default_franchisee_id' => ['nullable', 'integer', 'min:1'],
            'default_store_id' => ['nullable', 'integer', 'min:1'],
            'account_type_hint' => ['nullable', 'string', 'max:64'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'min:1'],
            'store_scope_store_ids' => ['nullable', 'array'],
            'store_scope_store_ids.*' => ['integer', 'min:1'],
            'operator_user_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success(
            $this->merchantUserService->store($validated),
            'merchant user created'
        );
    }

    public function show(int $merchantUserId): JsonResponse
    {
        return ApiResponse::success($this->merchantUserService->show($merchantUserId));
    }

    public function update(Request $request, int $merchantUserId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'display_name' => ['required', 'string', 'max:128'],
            'account' => ['nullable', 'string', 'max:191'],
            'mobile' => ['nullable', 'string', 'max:32'],
            'status' => ['nullable', 'string', Rule::in(['active', 'disabled', 'draft'])],
            'default_franchisee_id' => ['nullable', 'integer', 'min:1'],
            'default_store_id' => ['nullable', 'integer', 'min:1'],
            'account_type_hint' => ['nullable', 'string', 'max:64'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'min:1'],
            'store_scope_store_ids' => ['nullable', 'array'],
            'store_scope_store_ids.*' => ['integer', 'min:1'],
            'operator_user_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success(
            $this->merchantUserService->update($merchantUserId, $validated),
            'merchant user updated'
        );
    }

    public function destroy(Request $request, int $merchantUserId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'operator_user_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        $this->merchantUserService->delete($merchantUserId, $validated['operator_user_id'] ?? null);

        return ApiResponse::success([
            'merchant_user_id' => $merchantUserId,
        ], 'merchant user deleted');
    }

    public function changeStatus(Request $request, int $merchantUserId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'status' => ['required', 'string', Rule::in(['active', 'disabled', 'draft'])],
            'reason' => ['nullable', 'string', 'max:255'],
            'operator_user_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success(
            $this->merchantUserService->changeStatus($merchantUserId, $validated),
            'merchant user status updated'
        );
    }

    public function resetPassword(Request $request, int $merchantUserId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'password' => ['required', 'string', 'min:6', 'max:64'],
            'operator_user_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success(
            $this->merchantUserService->resetPassword($merchantUserId, $validated),
            'merchant user password reset'
        );
    }

    public function bindRoles(Request $request, int $merchantUserId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'role_ids' => ['required', 'array'],
            'role_ids.*' => ['integer', 'min:1'],
            'membership_identifier' => ['nullable', 'string', 'max:128'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'operator_user_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success(
            $this->merchantUserService->bindRoles($merchantUserId, $validated),
            'merchant user roles bound'
        );
    }

    public function bindStoreScope(Request $request, int $merchantUserId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'scope_mode' => ['required', 'string', Rule::in(['single_store', 'multi_store', 'all_franchisee_stores', 'agent_authorized_stores'])],
            'membership_identifier' => ['nullable', 'string', 'max:128'],
            'franchisee_id' => ['nullable', 'integer', 'min:1'],
            'store_id' => ['nullable', 'integer', 'min:1'],
            'store_ids' => ['nullable', 'array'],
            'store_ids.*' => ['integer', 'min:1'],
            'scope_group_key' => ['nullable', 'string', 'max:128'],
            'data_scope_version' => ['nullable', 'integer', 'min:1'],
            'operator_user_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        return ApiResponse::success(
            $this->merchantUserService->bindStoreScope($merchantUserId, $validated),
            'merchant user store scope bound'
        );
    }
}
