<?php

declare(strict_types=1);

namespace App\Modules\DataAnalysis\Application\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BusinessAlertManagementService
{
    private const TIMEZONE = 'Asia/Shanghai';

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateStatus(int $alertId, array $payload): array
    {
        if (! Schema::hasTable('business_alerts')) {
            return ['status' => 'not_found', 'alert_id' => $alertId];
        }

        $alert = DB::table('business_alerts')->where('id', $alertId)->first();
        if ($alert === null) {
            return ['status' => 'not_found', 'alert_id' => $alertId];
        }

        $targetStatus = (string) $payload['status'];
        $note = isset($payload['note']) && is_string($payload['note']) && $payload['note'] !== ''
            ? $payload['note']
            : null;
        $now = CarbonImmutable::now(self::TIMEZONE);

        $payloadJson = $this->decodeJson($alert->payload_json);
        $history = is_array($payloadJson['status_history'] ?? null) ? $payloadJson['status_history'] : [];
        $history[] = [
            'from_status' => (string) $alert->status,
            'to_status' => $targetStatus,
            'note' => $note,
            'changed_at' => $now->toDateTimeString(),
        ];
        $payloadJson['status_history'] = $history;

        DB::table('business_alerts')
            ->where('id', $alertId)
            ->update([
                'status' => $targetStatus,
                'resolved_at' => $targetStatus === 'recovered' ? $now->toDateTimeString() : null,
                'payload_json' => json_encode($payloadJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'updated_at' => $now->toDateTimeString(),
            ]);

        return [
            'id' => $alertId,
            'status' => $targetStatus,
            'note' => $note,
            'resolved_at' => $targetStatus === 'recovered' ? $now->toDateTimeString() : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJson(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        }

        return [];
    }
}
