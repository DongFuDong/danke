<?php

declare(strict_types=1);

namespace App\Modules\System\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class SystemConfigRuntimeService
{
    /**
     * @return array<string, mixed>
     */
    public function overrides(string $groupCode): array
    {
        if (!Schema::hasTable('system_config_entries')) {
            return [];
        }

        return DB::table('system_config_entries')
            ->where('group_code', $groupCode)
            ->get(['config_key', 'value_json'])
            ->reduce(
                function (array $carry, object $row): array {
                    $carry[(string) $row->config_key] = $this->decodeJsonValue($row->value_json);
                    return $carry;
                },
                [],
            );
    }

    /**
     * @param array<string, mixed> $base
     * @return array<string, mixed>
     */
    public function mergePaymentCenterConfig(array $base): array
    {
        foreach (['payment', 'third-party'] as $groupCode) {
            foreach ($this->overrides($groupCode) as $configKey => $value) {
                data_set($base, 'channels.'.$configKey, $value);
            }
        }

        return $base;
    }

    private function decodeJsonValue(mixed $value): mixed
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
    }
}
