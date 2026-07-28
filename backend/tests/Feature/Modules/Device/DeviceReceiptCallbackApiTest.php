<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Device;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DeviceReceiptCallbackApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh', [
            '--path' => 'database/migrations/device',
            '--realpath' => false,
            '--force' => true,
        ]);

        DB::table('device_commands')->insert([
            'command_no' => 'OPEN_DOOR:101:callback-1',
            'command_type' => 'OPEN_DOOR',
            'gateway_code' => 'k500',
            'request_source' => 'feature.test',
            'status' => 'SENT',
            'device_id' => 101,
            'command_payload_json' => json_encode(['retry_count' => 0], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'business_payload_json' => json_encode([], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('command_correlations')->insert([
            'command_no' => 'OPEN_DOOR:101:callback-1',
            'device_id' => 101,
            'message_id' => 'msg-callback-1',
            'serial' => 'SN-CALLBACK-1',
            'vendor_request_no' => 'vendor-callback-1',
            'device_sn' => 'SN-CALLBACK-1',
            'recorded_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_device_receipt_callback_marks_command_acked(): void
    {
        $response = $this->postJson('/api/callback/devices/receipts/k500', [
            'device_id' => 101,
            'receipt_no' => 'receipt-callback-1',
            'msg_id' => 'msg-callback-1',
            'command_no' => 'OPEN_DOOR:101:callback-1',
            'result' => 'success',
            'online_status' => 'online',
        ]);

        $response
            ->assertStatus(202)
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.status', 'handled')
            ->assertJsonPath('data.command_no', 'OPEN_DOOR:101:callback-1');

        $this->assertSame(
            'ACKED',
            DB::table('device_commands')->where('command_no', 'OPEN_DOOR:101:callback-1')->value('status')
        );
        $this->assertSame(1, DB::table('device_receipts')->where('command_no', 'OPEN_DOOR:101:callback-1')->count());
    }
}
