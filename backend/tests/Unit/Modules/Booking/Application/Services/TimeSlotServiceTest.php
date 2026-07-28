<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Booking\Application\Services;

use App\Modules\Booking\Application\Services\TimeSlotService;
use App\Modules\Booking\Domain\Contracts\PricePreviewClient;
use App\Modules\Booking\Domain\Policies\CleaningBufferPolicy;
use PHPUnit\Framework\TestCase;

class TimeSlotServiceTest extends TestCase
{
    public function test_query_available_slots_returns_backend_available_slots_with_price_placeholders(): void
    {
        date_default_timezone_set('Asia/Shanghai');

        $service = new TimeSlotService(
            pricePreviewClient: new class implements PricePreviewClient
            {
                public function previewSlots(int $storeId, int $roomId, array $slots, array $context = []): array
                {
                    return [
                        'delegates_to' => 'PricingCenter',
                        'slot_count' => count($slots),
                    ];
                }
            },
            cleaningBufferPolicy: new CleaningBufferPolicy(),
        );

        $result = $service->queryAvailableSlots([
            'store_id' => 9,
            'room_id' => 301,
            'date' => '2026-06-05',
            'start_at' => '2026-06-05 10:00:00',
            'slot_count' => 4,
            'interval_minutes' => 30,
            'business_hours' => [
                ['start' => '10:00', 'end' => '12:00'],
            ],
        ]);

        $this->assertSame('query_available_slots', $result['action']);
        $this->assertArrayHasKey('available_slots', $result);
        $this->assertCount(4, $result['available_slots']);
        $this->assertTrue($result['available_slots'][0]['is_available']);
        $this->assertSame('available', $result['available_slots'][0]['availability_status']);
        $this->assertSame('placeholder', $result['available_slots'][0]['price_placeholder']['status']);
        $this->assertSame('CNY', $result['available_slots'][0]['price_placeholder']['currency']);
        $this->assertSame('2026-06-05', $result['query_date']);
        $this->assertSame(30, $result['cleaning_buffer_policy']);
        $this->assertSame(4, $result['price_preview']['slot_count']);
    }

    public function test_query_available_slots_marks_occupied_cleaning_buffer_and_business_end_reasons(): void
    {
        $service = new TimeSlotService(
            cleaningBufferPolicy: new CleaningBufferPolicy(),
        );

        $result = $service->queryAvailableSlots([
            'store_id' => 9,
            'room_id' => 301,
            'date' => '2026-06-05',
            'start_at' => '2026-06-05 10:00:00',
            'slot_count' => 5,
            'interval_minutes' => 30,
            'business_hours' => [
                ['start' => '10:00', 'end' => '11:30'],
            ],
            'occupied_ranges' => [
                [
                    'room_id' => 301,
                    'start_at' => '2026-06-05 10:00:00',
                    'end_at' => '2026-06-05 10:30:00',
                ],
            ],
        ]);

        $this->assertFalse($result['available_slots'][0]['is_available']);
        $this->assertSame('occupied', $result['available_slots'][0]['unavailable_reason']);
        $this->assertFalse($result['available_slots'][1]['is_available']);
        $this->assertSame('cleaning_buffer', $result['available_slots'][1]['unavailable_reason']);
        $this->assertTrue($result['available_slots'][2]['is_available']);
        $this->assertFalse($result['available_slots'][4]['is_available']);
        $this->assertSame('outside_business_hours', $result['available_slots'][4]['unavailable_reason']);
    }

    public function test_query_available_slots_supports_cross_day_business_windows(): void
    {
        $service = new TimeSlotService(
            cleaningBufferPolicy: new CleaningBufferPolicy(),
        );

        $result = $service->queryAvailableSlots([
            'store_id' => 9,
            'room_id' => 302,
            'date' => '2026-06-05',
            'start_at' => '2026-06-05 22:00:00',
            'interval_minutes' => 60,
            'slot_duration_minutes' => 60,
            'business_hours' => [
                ['start' => '22:00', 'end' => '02:00'],
            ],
        ]);

        $this->assertSame('2026-06-06T00:00:00+08:00', $result['available_slots'][2]['start_at']);
        $this->assertSame('2026-06-06T02:00:00+08:00', $result['available_slots'][3]['end_at']);
        $this->assertTrue($result['available_slots'][3]['is_available']);
        $this->assertFalse($result['available_slots'][4]['is_available']);
        $this->assertSame('outside_business_hours', $result['available_slots'][4]['unavailable_reason']);
    }

    public function test_query_available_slots_marks_disabled_room_as_unavailable(): void
    {
        $service = new TimeSlotService(
            cleaningBufferPolicy: new CleaningBufferPolicy(),
        );

        $result = $service->queryAvailableSlots([
            'store_id' => 9,
            'room_id' => 303,
            'date' => '2026-06-05',
            'start_at' => '2026-06-05 10:00:00',
            'slot_count' => 2,
            'interval_minutes' => 30,
            'business_hours' => [
                ['start' => '10:00', 'end' => '12:00'],
            ],
            'room_profile' => [
                'enabled_flag' => false,
                'current_state' => 'DISABLED',
            ],
        ]);

        $this->assertFalse($result['available_slots'][0]['is_available']);
        $this->assertSame('room_disabled', $result['available_slots'][0]['unavailable_reason']);
        $this->assertSame('disabled', $result['available_slots'][0]['status']);
    }

    public function test_assert_slot_available_returns_centralized_conflict_flags(): void
    {
        $service = new TimeSlotService(
            cleaningBufferPolicy: new CleaningBufferPolicy(),
        );

        $result = $service->assertSlotAvailable([
            'store_id' => 9,
            'room_id' => 301,
            'start_at' => '2026-06-05 10:30:00',
            'end_at' => '2026-06-05 11:00:00',
            'business_hours' => [
                ['start' => '10:00', 'end' => '12:00'],
            ],
            'room_profile' => [
                'enabled_flag' => true,
                'current_state' => 'IDLE',
            ],
            'occupied_ranges' => [
                [
                    'room_id' => 301,
                    'start_at' => '2026-06-05 10:00:00',
                    'end_at' => '2026-06-05 10:30:00',
                ],
            ],
        ]);

        $this->assertFalse($result['available']);
        $this->assertSame('cleaning_buffer', $result['unavailable_reason']);
        $this->assertTrue($result['conflict_rules']['cleaning_buffer_conflict']);
        $this->assertFalse($result['conflict_rules']['existing_booking_conflict']);
        $this->assertStringContainsString('backend rules', $result['message']);
    }
}
