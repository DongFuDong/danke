<?php

declare(strict_types=1);

namespace App\Modules\Content\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Content\Application\Services\ContentOperationService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminContentController extends Controller
{
    public function __construct(
        private readonly ContentOperationService $contentOperationService
    ) {
    }

    public function overview(Request $request): JsonResponse
    {
        return ApiResponse::success($this->contentOperationService->overview($request->query()));
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success($this->contentOperationService->list($request->query()));
    }

    public function show(int $contentItemId): JsonResponse
    {
        $detail = $this->contentOperationService->show($contentItemId);

        if ($detail === null) {
            return ApiResponse::error(140404, 'content item not found', 404);
        }

        return ApiResponse::success($detail);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), $this->upsertRules())->validate();

        return ApiResponse::success(
            $this->contentOperationService->create($validated, $this->resolveOperator($request)),
            'content item created',
            201
        );
    }

    public function update(Request $request, int $contentItemId): JsonResponse
    {
        $validated = Validator::make($request->all(), $this->upsertRules())->validate();
        $detail = $this->contentOperationService->update($contentItemId, $validated, $this->resolveOperator($request));

        if ($detail === null) {
            return ApiResponse::error(140404, 'content item not found', 404);
        }

        return ApiResponse::success($detail, 'content item updated');
    }

    public function publish(Request $request, int $contentItemId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'mode' => ['required', 'string', Rule::in(['publish', 'offline'])],
            'publish_at' => ['nullable', 'date'],
            'offline_at' => ['nullable', 'date'],
            'remark' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $detail = $this->contentOperationService->publish($contentItemId, $validated, $this->resolveOperator($request));

        if ($detail === null) {
            return ApiResponse::error(140404, 'content item not found', 404);
        }

        return ApiResponse::success($detail, $validated['mode'] === 'offline' ? 'content item offlined' : 'content item published');
    }

    public function operationLogs(int $contentItemId): JsonResponse
    {
        return ApiResponse::success($this->contentOperationService->operationLogs($contentItemId));
    }

    /**
     * @return array<string, list<\Illuminate\Contracts\Validation\ValidationRule|array|string>>
     */
    private function upsertRules(): array
    {
        return [
            'content_type' => ['required', 'string', Rule::in(['banner', 'popup', 'announcement', 'faq', 'activity_topic', 'new_store_opening', 'user_guide'])],
            'placement_code' => ['required', 'string', Rule::in(['home_banner', 'home_popup', 'announcement_center', 'faq_center', 'activity_topic', 'new_store_opening', 'user_guide'])],
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:500'],
            'cover_image_url' => ['nullable', 'string', 'max:2000'],
            'link_url' => ['nullable', 'string', 'max:2000'],
            'link_label' => ['nullable', 'string', 'max:64'],
            'body' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'display_scope_type' => ['nullable', 'string', Rule::in(['platform', 'stores'])],
            'display_scope_store_ids' => ['nullable', 'array'],
            'display_scope_store_ids.*' => ['integer', 'min:1'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:32'],
            'payload' => ['nullable', 'array'],
            'publish_at' => ['nullable', 'date'],
            'offline_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveOperator(Request $request): array
    {
        $account = $request->attributes->get('admin_account');
        $role = $request->attributes->get('admin_role');

        return [
            'id' => is_array($account) ? ($account['id'] ?? null) : null,
            'username' => is_array($account) ? ($account['username'] ?? null) : null,
            'display_name' => is_array($account) ? ($account['display_name'] ?? null) : null,
            'role_code' => is_array($role) ? ($role['code'] ?? null) : null,
        ];
    }
}
