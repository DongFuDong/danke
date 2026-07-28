<?php

declare(strict_types=1);

namespace App\Modules\SceneCenter\Application\Services;

use App\Modules\Device\Domain\Contracts\DeviceBindingRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceRepositoryInterface;
use App\Modules\Device\Domain\Entities\Device;
use App\Modules\Device\Domain\Entities\DeviceBinding;

class SceneDeviceSelector
{
    public function __construct(
        private readonly DeviceRepositoryInterface $deviceRepository,
        private readonly DeviceBindingRepositoryInterface $deviceBindingRepository,
        private readonly ?array $selectorDefinitions = null,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     * @return list<array{device: Device, binding: ?DeviceBinding}>
     */
    public function select(string $targetSelectorCode, array $context): array
    {
        $definitions = $this->selectorDefinitions['selectors'] ?? $this->selectorDefinitions ?? [];

        /** @var array<string, mixed> $selectorConfig */
        $selectorConfig = $definitions[$targetSelectorCode]
            ?? (function_exists('config') ? config('scene_room_orchestration.selectors.' . $targetSelectorCode, []) : []);
        if ($selectorConfig === []) {
            return [];
        }

        $roomId = isset($context['room_id']) && is_numeric($context['room_id']) ? (int) $context['room_id'] : null;
        $storeId = isset($context['store_id']) && is_numeric($context['store_id']) ? (int) $context['store_id'] : null;
        $deviceTypeCodes = $selectorConfig['device_type_codes'] ?? [];
        $metadataTargetCodes = $selectorConfig['metadata_target_codes'] ?? [];
        $publicAreaCodes = $selectorConfig['binding_public_area_codes'] ?? [];
        $bindingScope = (string) ($selectorConfig['binding_scope'] ?? 'room');

        $bindings = $this->deviceBindingRepository->all();
        $matched = [];

        foreach ($bindings as $binding) {
            if ($bindingScope === 'room' && $roomId !== null && $binding->roomId !== $roomId) {
                continue;
            }

            if ($bindingScope === 'store' && $storeId !== null && $binding->storeId !== $storeId) {
                continue;
            }

            if ($publicAreaCodes !== [] && ! in_array($binding->publicAreaCode, $publicAreaCodes, true)) {
                continue;
            }

            $device = $this->deviceRepository->findById($binding->deviceId);
            if ($device === null) {
                continue;
            }

            if ($deviceTypeCodes !== [] && ! in_array($device->deviceTypeCode->value, $deviceTypeCodes, true)) {
                continue;
            }

            if ($metadataTargetCodes !== [] && ! array_intersect($metadataTargetCodes, (array) ($device->metadata['scene_targets'] ?? []))) {
                continue;
            }

            $matched[] = [
                'device' => $device,
                'binding' => $binding,
            ];
        }

        return $matched;
    }
}
