<?php

declare(strict_types=1);

namespace App\Modules\Device\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Device\Application\Services\DeviceAssetService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminDeviceAssetController extends Controller
{
    public function __construct(
        private readonly DeviceAssetService $deviceAssetService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success($this->deviceAssetService->list($request->query()));
    }

    public function show(int $deviceId): JsonResponse
    {
        $detail = $this->deviceAssetService->show($deviceId);

        if ($detail === null) {
            return ApiResponse::error(160404, 'device not found', 404);
        }

        return ApiResponse::success($detail);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'device_no' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:128'],
            'store_id' => ['required', 'integer', 'min:1'],
            'device_kind' => ['required', 'string', 'max:32'],
            'device_type' => ['required', 'string', 'max:32'],
            'device_type_code' => ['required', 'string', 'max:64'],
            'status' => ['nullable', 'string', 'max:32'],
            'online_status' => ['nullable', 'string', 'max:32'],
            'gateway_id' => ['nullable', 'integer', 'min:1'],
            'gateway_device_id' => ['nullable', 'integer', 'min:1'],
            'serial_no' => ['nullable', 'string', 'max:64'],
            'external_device_id' => ['nullable', 'string', 'max:64'],
            'metadata' => ['nullable', 'array'],
            'device_protocol_id' => ['nullable', 'integer', 'min:1'],
            'protocol' => ['nullable', 'array'],
            'protocol.name' => ['nullable', 'string', 'max:128'],
            'protocol.protocol_type' => ['required_without:device_protocol_id', 'string', 'max:64'],
            'protocol.protocol_profile_code' => ['nullable', 'string', 'max:64'],
            'protocol.gateway_type_code' => ['nullable', 'string', 'max:64'],
            'protocol.enabled_flag' => ['nullable', 'boolean'],
            'protocol.config' => ['nullable', 'array'],
            'protocol.metadata' => ['nullable', 'array'],
        ])->validate();

        $result = $this->deviceAssetService->create($validated + $request->all());

        return ApiResponse::success($result, 'device created', 201);
    }

    public function bindRoom(int $deviceId, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'room_id' => ['required', 'integer', 'min:1'],
            'metadata' => ['nullable', 'array'],
        ])->validate();

        $result = $this->deviceAssetService->bindRoom($deviceId, $validated + $request->all());

        return ApiResponse::success($result, 'device room bound');
    }
}
