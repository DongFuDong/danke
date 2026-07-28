<?php

declare(strict_types=1);

namespace App\Modules\Device\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Device\Application\Services\DeviceAckIngress;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeviceReceiptCallbackController extends Controller
{
    public function __construct(
        private readonly DeviceAckIngress $deviceAckIngress,
    ) {
    }

    public function ingress(string $protocolType, Request $request): JsonResponse
    {
        Validator::make(
            ['protocol_type' => $protocolType] + $request->all(),
            [
                'protocol_type' => ['required', 'string', 'max:64'],
                'device_id' => ['nullable', 'integer', 'min:1'],
                'receipt_no' => ['nullable', 'string', 'max:128'],
                'msg_id' => ['nullable', 'string', 'max:128'],
                'message_id' => ['nullable', 'string', 'max:128'],
                'command_no' => ['nullable', 'string', 'max:128'],
                'serial' => ['nullable', 'string', 'max:128'],
                'vendor_request_no' => ['nullable', 'string', 'max:128'],
                'device_sn' => ['nullable', 'string', 'max:128'],
            ],
        )->validate();

        $result = $this->deviceAckIngress->ingest($protocolType, $request->all());

        return ApiResponse::success($result, 'device receipt accepted', 202);
    }
}
