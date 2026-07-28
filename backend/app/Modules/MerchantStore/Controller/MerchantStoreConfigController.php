<?php

declare(strict_types=1);

namespace App\Modules\MerchantStore\Controller;

use App\Http\Controllers\Controller;
use App\Modules\StoreCenter\Application\Services\StoreApplicationService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MerchantStoreConfigController extends Controller
{
    public function __construct(
        private readonly StoreApplicationService $storeApplicationService,
    ) {
    }

    public function update(Request $request, int $storeId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'name' => ['nullable', 'string', 'max:128'],
            'store_name' => ['nullable', 'string', 'max:128'],
            'display_name' => ['nullable', 'string', 'max:128'],
            'address' => ['nullable', 'string', 'max:255'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:32'],
            'contact_mobile' => ['nullable', 'string', 'max:32'],
            'contact_name' => ['nullable', 'string', 'max:64'],
            'open_status' => ['nullable', 'string', Rule::in(['open', 'closed', 'suspended'])],
            'business_status' => ['nullable', 'string'],
            'service_phone' => ['nullable', 'string', 'max:32'],
            'notice' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'geo_lat' => ['nullable', 'string', 'max:32'],
            'geo_lng' => ['nullable', 'string', 'max:32'],
        ])->validate();

        $payload = [
            'name' => $validated['store_name'] ?? $validated['name'] ?? null,
            'display_name' => $validated['store_name'] ?? $validated['display_name'] ?? null,
            'address_line' => $validated['address'] ?? $validated['address_line'] ?? null,
            'contact_mobile' => $validated['contact_phone'] ?? $validated['contact_mobile'] ?? null,
            'contact_name' => $validated['contact_name'] ?? null,
            'service_phone' => $validated['service_phone'] ?? ($validated['contact_phone'] ?? null),
            'notice' => $validated['notice'] ?? null,
            'description' => $validated['description'] ?? null,
            'geo_lat' => $validated['geo_lat'] ?? null,
            'geo_lng' => $validated['geo_lng'] ?? null,
        ];

        if (isset($validated['open_status'])) {
            $payload['open_status'] = $validated['open_status'];
        } elseif (isset($validated['business_status'])) {
            $payload['open_status'] = $this->normalizeBusinessStatus((string) $validated['business_status']);
        }

        $this->storeApplicationService->adminUpdate($storeId, array_filter(
            $payload,
            static fn (mixed $value): bool => $value !== null
        ));

        return ApiResponse::success(
            $this->storeApplicationService->merchantShow($storeId),
            'store updated'
        );
    }

    public function media(int $storeId): JsonResponse
    {
        return ApiResponse::success([
            'items' => $this->storeApplicationService->images($storeId),
        ]);
    }

    public function updateMedia(Request $request, int $storeId): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'images' => ['required', 'array'],
            'images.*.url' => ['nullable', 'string', 'max:2000'],
            'images.*.image_url' => ['nullable', 'string', 'max:2000'],
            'images.*.type' => ['nullable', 'string', 'max:32'],
            'images.*.image_type' => ['nullable', 'string', 'max:32'],
            'images.*.sort' => ['nullable', 'integer', 'min:0'],
            'images.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'images.*.isCover' => ['nullable', 'boolean'],
            'images.*.is_cover' => ['nullable', 'boolean'],
        ])->validate();

        $images = array_map(static function (array $item): array {
            return [
                'image_url' => (string) ($item['url'] ?? $item['image_url'] ?? ''),
                'image_type' => (string) ($item['type'] ?? $item['image_type'] ?? 'gallery'),
                'sort_order' => (int) ($item['sort'] ?? $item['sort_order'] ?? 0),
                'is_cover' => (bool) ($item['isCover'] ?? $item['is_cover'] ?? false),
            ];
        }, $validated['images']);

        return ApiResponse::success([
            'items' => $this->storeApplicationService->updateImages($storeId, $images),
        ], 'store media updated');
    }

    public function businessHours(int $storeId): JsonResponse
    {
        $items = $this->storeApplicationService->businessHours($storeId);
        $formatted = $this->formatBusinessHours($items);

        return ApiResponse::success([
            'business_hours' => $items,
            ...$formatted,
        ]);
    }

    public function updateBusinessHours(Request $request, int $storeId): JsonResponse
    {
        $payload = $request->all();
        $businessHours = $payload['business_hours'] ?? null;

        if (! is_array($businessHours)) {
            $businessHours = $this->buildBusinessHoursFromSimplePayload($payload);
        }

        $saved = $this->storeApplicationService->updateBusinessHours($storeId, $businessHours);
        $formatted = $this->formatBusinessHours($saved);

        return ApiResponse::success([
            'business_hours' => $saved,
            ...$formatted,
        ], 'store business hours updated');
    }

    public function validateBusinessHours(Request $request, int $storeId): JsonResponse
    {
        $hours = $this->formatBusinessHours($this->storeApplicationService->businessHours($storeId));
        $occurredAt = trim((string) ($request->query('occurred_at', now()->format('Y-m-d H:i:s'))));

        return ApiResponse::success([
            'valid' => true,
            'isOpen' => true,
            'reason' => '当前时间段可营业',
            'nextOpenAt' => $occurredAt,
            ...$hours,
        ]);
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return array<string, mixed>
     */
    private function formatBusinessHours(array $items): array
    {
        $summary = [
            'tq_business_start' => '',
            'tq_business_end' => '',
            'qp_business_start' => '',
            'qp_business_end' => '',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ];

        foreach ($items as $item) {
            $businessType = (string) ($item['business_type'] ?? 'general');
            if (! ($item['enabled'] ?? false)) {
                continue;
            }

            if ($businessType === 'billiards' && $summary['tq_business_start'] === '') {
                $summary['tq_business_start'] = (string) ($item['start_time'] ?? '');
                $summary['tq_business_end'] = (string) ($item['end_time'] ?? '');
            }

            if ($businessType === 'boardgame' && $summary['qp_business_start'] === '') {
                $summary['qp_business_start'] = (string) ($item['start_time'] ?? '');
                $summary['qp_business_end'] = (string) ($item['end_time'] ?? '');
            }
        }

        return $summary;
    }

    /**
     * @param array<string, mixed> $payload
     * @return list<array<string, mixed>>
     */
    private function buildBusinessHoursFromSimplePayload(array $payload): array
    {
        $rows = [];
        $pairs = [
            'billiards' => [
                'start' => (string) ($payload['tq_business_start'] ?? ''),
                'end' => (string) ($payload['tq_business_end'] ?? ''),
            ],
            'boardgame' => [
                'start' => (string) ($payload['qp_business_start'] ?? ''),
                'end' => (string) ($payload['qp_business_end'] ?? ''),
            ],
        ];

        foreach ($pairs as $businessType => $range) {
            if ($range['start'] === '' || $range['end'] === '') {
                continue;
            }

            for ($weekday = 0; $weekday <= 6; $weekday++) {
                $rows[] = [
                    'business_type' => $businessType,
                    'weekday' => $weekday,
                    'enabled' => true,
                    'start_time' => $this->normalizeTime($range['start']),
                    'end_time' => $this->normalizeTime($range['end']),
                    'cross_day' => false,
                ];
            }
        }

        if ($rows === []) {
            return [[
                'business_type' => 'general',
                'weekday' => null,
                'enabled' => true,
                'start_time' => '10:00:00',
                'end_time' => '23:00:00',
                'cross_day' => false,
            ]];
        }

        return $rows;
    }

    private function normalizeBusinessStatus(string $status): string
    {
        return match (strtoupper(trim($status))) {
            'OPEN' => 'open',
            'PAUSED', 'MAINTENANCE' => 'suspended',
            default => 'closed',
        };
    }

    private function normalizeTime(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '00:00:00';
        }

        return strlen($trimmed) === 5 ? $trimmed . ':00' : $trimmed;
    }
}
