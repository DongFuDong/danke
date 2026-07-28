<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Repositories;

use App\Modules\Device\Domain\Entities\DeviceProtocol;
use App\Modules\Device\Domain\Enums\GatewayTypeCode;
use App\Modules\Device\Domain\Enums\ProtocolProfileCode;
use Illuminate\Support\Facades\DB;

class EloquentDeviceProtocolRepository
{
    public function save(DeviceProtocol $protocol): DeviceProtocol
    {
        $payload = [
            'protocol_no' => $protocol->protocolNo,
            'name' => $protocol->name,
            'protocol_type' => $protocol->protocolType,
            'protocol_profile_code' => $protocol->protocolProfileCode->value,
            'gateway_type_code' => $protocol->gatewayTypeCode->value,
            'enabled_flag' => $protocol->enabledFlag ? 1 : 0,
            'config' => json_encode($protocol->config, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'metadata' => json_encode($protocol->metadata, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'updated_at' => now(),
        ];

        if ($protocol->id === null) {
            $payload['created_at'] = now();
            $id = (int) DB::table('device_protocols')->insertGetId($payload);

            return $this->findById($id) ?? $protocol;
        }

        DB::table('device_protocols')
            ->where('id', $protocol->id)
            ->update($payload);

        return $this->findById($protocol->id) ?? $protocol;
    }

    public function findById(int $id): ?DeviceProtocol
    {
        $row = DB::table('device_protocols')->where('id', $id)->first();

        return $row ? $this->map($row) : null;
    }

    private function map(object $row): DeviceProtocol
    {
        return new DeviceProtocol(
            id: (int) $row->id,
            protocolNo: (string) $row->protocol_no,
            name: (string) $row->name,
            protocolType: (string) $row->protocol_type,
            protocolProfileCode: ProtocolProfileCode::tryFrom((string) $row->protocol_profile_code) ?? ProtocolProfileCode::NONE,
            gatewayTypeCode: GatewayTypeCode::tryFrom((string) $row->gateway_type_code) ?? GatewayTypeCode::NONE,
            enabledFlag: (bool) $row->enabled_flag,
            config: is_string($row->config) ? json_decode($row->config, true, 512, JSON_THROW_ON_ERROR) : [],
            metadata: is_string($row->metadata) ? json_decode($row->metadata, true, 512, JSON_THROW_ON_ERROR) : [],
        );
    }
}
