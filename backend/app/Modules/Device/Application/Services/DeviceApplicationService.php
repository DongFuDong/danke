<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

class DeviceApplicationService
{
    public function overview(): array
    {
        return [
            'module' => 'Device',
            'status' => 'ready',
            'message' => 'Device center skeleton is ready.',
            'services' => [
                'device_registry',
                'device_binding',
                'device_catalog',
                'device_query',
                'device_state',
                'device_config',
                'device_log',
                'device_state_projector',
                'legacy_device_read_adapter',
            ],
            'new_truth_over_legacy_adapter' => true,
            'shared_for_user_merchant_admin' => true,
        ];
    }
}
