<?php

declare(strict_types=1);

namespace App\Modules\StoreInitialization\Application\Services;

use App\Modules\StoreInitialization\Application\DTO\InitializationPreviewDto;
use App\Modules\StoreInitialization\Domain\Entities\DeviceTemplate;
use App\Modules\StoreInitialization\Domain\Entities\PriceRuleTemplate;
use App\Modules\StoreInitialization\Domain\Entities\RoomTemplate;
use App\Modules\StoreInitialization\Domain\Entities\StoreTemplate;

class InitializationPreviewService
{
    public function __construct(
        private readonly StoreTemplateService $storeTemplateService,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function preview(array $payload): array
    {
        $template = $this->storeTemplateService->legacyDefaultTemplate();
        $dto = $this->buildPreview($template, $payload);

        return [
            'module' => 'StoreInitialization',
            'status' => 'ready',
            'preview' => $dto->toArray(),
            'message' => '门店初始化预览已生成。',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function buildPreview(StoreTemplate $template, array $payload = []): InitializationPreviewDto
    {
        $storeName = (string) ($payload['store_name'] ?? '预览门店');
        $contactPhone = (string) ($payload['contact_phone'] ?? '');

        $rooms = [];
        foreach ($template->roomTemplates as $roomTemplate) {
            foreach ($this->buildRoomRows($roomTemplate) as $roomRow) {
                $rooms[] = $roomRow;
            }
        }

        $devices = [];
        foreach ($template->deviceTemplates as $deviceTemplate) {
            foreach ($rooms as $room) {
                if ($room['business_type'] !== $deviceTemplate->businessType || ! $deviceTemplate->perRoom || ! $deviceTemplate->enabled) {
                    continue;
                }
                $devices[] = $this->buildDeviceRow($deviceTemplate, $room['room_name']);
            }
        }

        $prices = array_map(
            static fn (PriceRuleTemplate $item): array => [
                'business_type' => $item->businessType,
                'scope_type' => $item->scopeType,
                'rule_name' => $item->ruleName,
                'segments' => $item->segments,
            ],
            $template->priceRuleTemplates
        );

        return new InitializationPreviewDto(
            templateId: $template->id ?? 0,
            templateName: $template->name,
            stores: [[
                'store_name' => $storeName,
                'store_types' => $template->storeTypes,
                'store_status' => $template->storeStatus,
                'contact_phone' => $contactPhone,
                'staff_credential_mode' => $template->staffCredentialMode,
            ]],
            rooms: $rooms,
            devices: $devices,
            prices: $prices,
            meta: [
                'template_snapshot_required' => true,
                'password_setup_required' => $template->staffCredentialMode === 'password_setup_required',
            ],
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildRoomRows(RoomTemplate $template): array
    {
        $rows = [];

        for ($i = 0; $i < $template->roomCount; $i++) {
            $sequence = $template->startSequence + $i;
            $rows[] = [
                'category_name' => $template->categoryName,
                'business_type' => $template->businessType,
                'room_name' => sprintf('%s%02d', $template->roomPrefix, $sequence),
                'sequence' => $sequence,
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDeviceRow(DeviceTemplate $template, string $roomName): array
    {
        return [
            'business_type' => $template->businessType,
            'device_type' => $template->deviceType,
            'device_name' => str_replace('{room_name}', $roomName, $template->namePattern),
        ];
    }
}
