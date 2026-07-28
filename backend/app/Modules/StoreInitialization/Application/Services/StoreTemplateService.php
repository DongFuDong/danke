<?php

declare(strict_types=1);

namespace App\Modules\StoreInitialization\Application\Services;

use App\Modules\StoreInitialization\Application\Mappers\LegacyGenerateStoreMapper;
use App\Modules\StoreInitialization\Domain\Entities\DeviceTemplate;
use App\Modules\StoreInitialization\Domain\Entities\PriceRuleTemplate;
use App\Modules\StoreInitialization\Domain\Entities\RoomTemplate;
use App\Modules\StoreInitialization\Domain\Entities\StoreTemplate;

class StoreTemplateService
{
    public function __construct(
        private readonly LegacyGenerateStoreMapper $legacyGenerateStoreMapper,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function index(array $filters = []): array
    {
        $template = $this->legacyDefaultTemplate();

        return [
            'module' => 'StoreInitialization',
            'status' => 'placeholder',
            'filters' => $filters,
            'items' => [
                $this->serializeTemplate($template),
            ],
            'message' => 'Store template skeleton is ready.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function show(int $templateId): array
    {
        $template = $this->legacyDefaultTemplate();

        return [
            'module' => 'StoreInitialization',
            'status' => 'placeholder',
            'template_id' => $templateId,
            'item' => $this->serializeTemplate($template),
            'message' => 'Store template detail skeleton is ready.',
        ];
    }

    public function legacyDefaultTemplate(): StoreTemplate
    {
        $mapped = $this->legacyGenerateStoreMapper->map([
            'taiqiu_list' => [[], []],
            'qipai_list' => [[], []],
        ]);

        return new StoreTemplate(
            id: 1,
            templateNo: (string) $mapped['store_template']['template_no'],
            name: (string) $mapped['store_template']['name'],
            storeTypes: $mapped['store_template']['store_types'],
            storeStatus: (string) $mapped['store_template']['store_status'],
            enabled: (bool) $mapped['store_template']['enabled'],
            staffCredentialMode: (string) $mapped['store_template']['staff_credential_mode'],
            roomTemplates: array_map(
                static fn (array $item): RoomTemplate => new RoomTemplate(
                    id: null,
                    storeTemplateId: 1,
                    categoryName: (string) $item['category_name'],
                    businessType: (string) $item['business_type'],
                    roomPrefix: (string) $item['room_prefix'],
                    roomCount: (int) $item['room_count'],
                    startSequence: (int) $item['start_sequence'],
                    requiresSeparateCategory: (bool) $item['requires_separate_category'],
                ),
                $mapped['room_templates']
            ),
            deviceTemplates: array_map(
                static fn (array $item): DeviceTemplate => new DeviceTemplate(
                    id: null,
                    storeTemplateId: 1,
                    businessType: (string) $item['business_type'],
                    deviceType: (int) $item['device_type'],
                    namePattern: (string) $item['name_pattern'],
                    perRoom: (bool) $item['per_room'],
                    enabled: (bool) $item['enabled'],
                ),
                $mapped['device_templates']
            ),
            priceRuleTemplates: array_map(
                static fn (array $item): PriceRuleTemplate => new PriceRuleTemplate(
                    id: null,
                    storeTemplateId: 1,
                    businessType: (string) $item['business_type'],
                    scopeType: (string) $item['scope_type'],
                    ruleName: (string) $item['rule_name'],
                    segments: $item['segments'],
                ),
                $mapped['price_rule_templates']
            ),
            meta: $mapped['store_template']['meta'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(StoreTemplate $template): array
    {
        return $this->serializeTemplate($template);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTemplate(StoreTemplate $template): array
    {
        return [
            'id' => $template->id,
            'template_no' => $template->templateNo,
            'name' => $template->name,
            'store_types' => $template->storeTypes,
            'store_status' => $template->storeStatus,
            'enabled' => $template->enabled,
            'staff_credential_mode' => $template->staffCredentialMode,
            'room_templates' => array_map(
                static fn (RoomTemplate $item): array => [
                    'category_name' => $item->categoryName,
                    'business_type' => $item->businessType,
                    'room_prefix' => $item->roomPrefix,
                    'room_count' => $item->roomCount,
                    'start_sequence' => $item->startSequence,
                    'requires_separate_category' => $item->requiresSeparateCategory,
                ],
                $template->roomTemplates
            ),
            'device_templates' => array_map(
                static fn (DeviceTemplate $item): array => [
                    'business_type' => $item->businessType,
                    'device_type' => $item->deviceType,
                    'name_pattern' => $item->namePattern,
                    'per_room' => $item->perRoom,
                    'enabled' => $item->enabled,
                ],
                $template->deviceTemplates
            ),
            'price_rule_templates' => array_map(
                static fn (PriceRuleTemplate $item): array => [
                    'business_type' => $item->businessType,
                    'scope_type' => $item->scopeType,
                    'rule_name' => $item->ruleName,
                    'segments' => $item->segments,
                ],
                $template->priceRuleTemplates
            ),
            'meta' => $template->meta,
        ];
    }
}
