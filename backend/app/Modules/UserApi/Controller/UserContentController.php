<?php

declare(strict_types=1);

namespace App\Modules\UserApi\Controller;

use App\Http\Controllers\Controller;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserContentController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        if (! $this->hasContentTable()) {
            return ApiResponse::success([
                'summary' => [
                    'total' => 0,
                    'announcement_count' => 0,
                    'faq_count' => 0,
                    'activity_count' => 0,
                ],
            ]);
        }

        $items = $this->baseQuery($request)->get(['content_type']);

        return ApiResponse::success([
            'summary' => [
                'total' => $items->count(),
                'announcement_count' => $items->where('content_type', 'announcement')->count(),
                'faq_count' => $items->where('content_type', 'faq')->count(),
                'activity_count' => $items->where('content_type', 'activity_topic')->count(),
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $pageSize = max(1, min(100, (int) $request->query('page_size', 20)));

        if (! $this->hasContentTable()) {
            return ApiResponse::success([
                'items' => [],
                'meta' => [
                    'current_page' => $page,
                    'page_size' => $pageSize,
                    'total' => 0,
                    'total_pages' => 0,
                ],
            ]);
        }

        $query = $this->baseQuery($request);
        $total = (clone $query)->count();

        $items = $query
            ->orderBy('sort_order')
            ->orderByDesc('publish_at')
            ->orderByDesc('id')
            ->forPage($page, $pageSize)
            ->get()
            ->map(fn (object $row): array => $this->mapItem($row))
            ->values()
            ->all();

        return ApiResponse::success([
            'items' => $items,
            'meta' => [
                'current_page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $pageSize > 0 ? (int) ceil($total / $pageSize) : 0,
            ],
        ]);
    }

    public function show(Request $request, int $contentItemId): JsonResponse
    {
        if (! $this->hasContentTable()) {
            return ApiResponse::error(140404, 'content item not found', 404);
        }

        $item = $this->baseQuery($request)
            ->where('id', $contentItemId)
            ->first();

        if ($item === null) {
            return ApiResponse::error(140404, 'content item not found', 404);
        }

        return ApiResponse::success([
            'item' => $this->mapItem($item),
        ]);
    }

    private function hasContentTable(): bool
    {
        return Schema::hasTable('content_items');
    }

    private function baseQuery(Request $request)
    {
        $query = DB::table('content_items')
            ->whereNull('deleted_at')
            ->where('status', 'published')
            ->where(function ($builder): void {
                $builder->whereNull('publish_at')->orWhere('publish_at', '<=', now());
            })
            ->where(function ($builder): void {
                $builder->whereNull('offline_at')->orWhere('offline_at', '>', now());
            });

        $contentType = trim((string) $request->query('content_type', ''));
        if ($contentType !== '') {
            $query->where('content_type', $contentType);
        }

        $placementCode = trim((string) $request->query('placement_code', ''));
        if ($placementCode !== '') {
            $query->where('placement_code', $placementCode);
        }

        $keyword = trim((string) $request->query('keyword', ''));
        if ($keyword !== '') {
            $query->where(function ($builder) use ($keyword): void {
                $builder->where('title', 'like', "%{$keyword}%")
                    ->orWhere('summary', 'like', "%{$keyword}%")
                    ->orWhere('body', 'like', "%{$keyword}%");
            });
        }

        return $query;
    }

    private function mapItem(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'content_type' => (string) $row->content_type,
            'placement_code' => (string) $row->placement_code,
            'title' => (string) $row->title,
            'slug' => $row->slug !== null ? (string) $row->slug : null,
            'summary' => $row->summary !== null ? (string) $row->summary : null,
            'body' => $row->body !== null ? (string) $row->body : null,
            'cover_image_url' => $row->cover_image_url !== null ? (string) $row->cover_image_url : null,
            'link_url' => $row->link_url !== null ? (string) $row->link_url : null,
            'link_label' => $row->link_label !== null ? (string) $row->link_label : null,
            'publish_at' => $row->publish_at !== null ? (string) $row->publish_at : null,
            'created_at' => $row->created_at !== null ? (string) $row->created_at : null,
            'tags' => $this->decodeJsonArray($row->tags),
            'payload' => $this->decodeJsonObject($row->payload),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function decodeJsonArray(mixed $value): array
    {
        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, static fn (mixed $item): bool => is_string($item) && $item !== ''));
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonObject(mixed $value): array
    {
        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }
}
