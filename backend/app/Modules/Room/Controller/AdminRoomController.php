<?php

declare(strict_types=1);

namespace App\Modules\Room\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Room\Application\Services\AdminRoomService;
use App\Modules\Room\Domain\DTO\AdminRoomStateChangeDto;
use App\Modules\Room\Domain\DTO\AdminRoomUpsertDto;
use App\Modules\Room\Domain\Exceptions\RoomAdminException;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

class AdminRoomController extends Controller
{
    public function __construct(
        private readonly AdminRoomService $adminRoomService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success($this->adminRoomService->index($request->query()));
    }

    public function show(int $roomId): JsonResponse
    {
        return ApiResponse::success($this->adminRoomService->show($roomId));
    }

    public function roomTypes(Request $request): JsonResponse
    {
        return ApiResponse::success($this->adminRoomService->roomTypes($request->query()));
    }

    public function tags(Request $request): JsonResponse
    {
        return ApiResponse::success($this->adminRoomService->tags($request->query()));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), $this->roomRules())->validate();

        try {
            $room = $this->adminRoomService->store(AdminRoomUpsertDto::fromPayload($validated));
        } catch (InvalidArgumentException $exception) {
            return ApiResponse::validation(['room' => [$exception->getMessage()]]);
        }

        return ApiResponse::success($room, 'room created', 201);
    }

    public function update(Request $request, ?int $roomId = null): JsonResponse
    {
        $resolvedRoomId = $roomId ?? (isset($request['id']) ? (int) $request['id'] : null);
        if ($resolvedRoomId === null) {
            throw RoomAdminException::missingUpdateTarget();
        }

        $validated = Validator::make($request->all(), $this->roomRules())->validate();

        try {
            $room = $this->adminRoomService->update($resolvedRoomId, AdminRoomUpsertDto::fromPayload($validated));
        } catch (InvalidArgumentException $exception) {
            return ApiResponse::validation(['room' => [$exception->getMessage()]]);
        }

        return ApiResponse::success($room, 'room updated');
    }

    public function changeState(int $roomId, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'action' => ['required', 'string'],
            'expected_state_version' => ['nullable', 'integer', 'min:0'],
            'operator_type' => ['nullable', 'string'],
            'operator_id' => ['nullable', 'integer', 'min:1'],
            'current_order_id' => ['nullable', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:255'],
            'trace_id' => ['nullable', 'string', 'max:64'],
            'context' => ['nullable', 'array'],
        ])->validate();

        return ApiResponse::success(
            $this->adminRoomService->changeState($roomId, AdminRoomStateChangeDto::fromPayload($validated)),
            'room state changed'
        );
    }

    public function stateLogs(int $roomId, Request $request): JsonResponse
    {
        $limit = max(1, min(100, (int) $request->query('limit', 20)));

        return ApiResponse::success($this->adminRoomService->stateLogs($roomId, $limit));
    }

    public function images(int $roomId): JsonResponse
    {
        return ApiResponse::success($this->adminRoomService->images($roomId));
    }

    public function updateImages(int $roomId, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'images' => ['required', 'array'],
            'images.*.id' => ['nullable', 'integer', 'min:1'],
            'images.*.image_type' => ['required', 'string', 'max:32'],
            'images.*.image_url' => ['required', 'string', 'max:2000'],
            'images.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'images.*.is_primary' => ['nullable', 'boolean'],
            'images.*.meta' => ['nullable', 'array'],
        ])->validate();

        return ApiResponse::success(
            $this->adminRoomService->updateImages($roomId, $validated['images']),
            'room images updated'
        );
    }

    public function deviceBindings(int $roomId): JsonResponse
    {
        return ApiResponse::success($this->adminRoomService->deviceBindings($roomId));
    }

    public function bindDevice(int $roomId, Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'device_id' => ['required', 'integer', 'min:1'],
            'metadata' => ['nullable', 'array'],
        ])->validate();

        return ApiResponse::success(
            $this->adminRoomService->bindDevice($roomId, $validated),
            'room device bound'
        );
    }

    public function unbindDevice(int $roomId, int $deviceId): JsonResponse
    {
        return ApiResponse::success(
            $this->adminRoomService->unbindDevice($roomId, $deviceId),
            'room device unbound'
        );
    }

    public function bindingCheck(int $roomId): JsonResponse
    {
        return ApiResponse::success($this->adminRoomService->bindingCheck($roomId));
    }

    public function inspection(Request $request): JsonResponse
    {
        return ApiResponse::success($this->adminRoomService->inspection($request->query()));
    }

    /**
     * @return array<string, list<string>>
     */
    private function roomRules(): array
    {
        return [
            'store_id' => ['required', 'integer', 'min:1'],
            'room_type_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:128'],
            'code' => ['required', 'string', 'max:64'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:32'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'enabled_flag' => ['nullable', 'boolean'],
            'legacy_carport_id' => ['nullable', 'integer', 'min:1'],
            'display_meta' => ['nullable', 'array'],
            'decision_meta' => ['nullable', 'array'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'min:1'],
        ];
    }
}
