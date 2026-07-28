<?php

declare(strict_types=1);

namespace App\Modules\System\Controller;

use App\Http\Controllers\Controller;
use App\Modules\System\Application\Services\AdminAccountService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminAccountController extends Controller
{
    public function __construct(
        private readonly AdminAccountService $service,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success($this->service->index($request->query()));
    }

    public function show(int $accountId): JsonResponse
    {
        return ApiResponse::success($this->service->show($accountId));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'display_name' => ['required', 'string', 'max:128'],
            'username' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'min:6', 'max:64'],
            'role_code' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'string', Rule::in(['active', 'disabled', 'draft'])],
        ])->validate();

        return ApiResponse::success($this->service->store($validated), 'admin account created');
    }

    public function update(Request $request, int $accountId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'display_name' => ['required', 'string', 'max:128'],
            'username' => ['required', 'string', 'max:64'],
            'role_code' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'string', Rule::in(['active', 'disabled', 'draft'])],
        ])->validate();

        return ApiResponse::success($this->service->update($accountId, $validated), 'admin account updated');
    }

    public function destroy(int $accountId): JsonResponse
    {
        $this->service->delete($accountId);

        return ApiResponse::success([
            'admin_account_id' => $accountId,
        ], 'admin account deleted');
    }

    public function changeStatus(Request $request, int $accountId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'status' => ['required', 'string', Rule::in(['active', 'disabled', 'draft'])],
        ])->validate();

        return ApiResponse::success($this->service->changeStatus($accountId, $validated), 'admin account status updated');
    }

    public function resetPassword(Request $request, int $accountId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'password' => ['required', 'string', 'min:6', 'max:64'],
        ])->validate();

        return ApiResponse::success($this->service->resetPassword($accountId, $validated), 'admin account password reset');
    }
}
