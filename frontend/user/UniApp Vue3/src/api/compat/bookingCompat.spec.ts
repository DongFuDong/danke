import {
  adaptLegacyBookingCreatePayload,
  adaptLegacyBookingReschedulePayload,
  normalizeBookingDetailEnvelope,
  normalizeBookingSlotCalendar,
} from './bookingCompat';

function assert(condition: boolean, message: string): void {
  if (!condition) {
    throw new Error(message);
  }
}

function run(): void {
  const created = adaptLegacyBookingCreatePayload({
    store_id: 9,
    carport_id: 301,
    start_time: 1780531200,
    end_time: 1780538400,
    plan_id: 12,
    member_card_id: 77,
  });

  assert(created.room_id === 301, 'Legacy booking create room_id adaptation failed.');
  assert(created.package_plan_id === 12, 'Legacy booking create plan adaptation failed.');
  assert(created.start_at === '2026-06-04 08:00:00', 'Legacy booking create start_at adaptation failed.');

  const reschedule = adaptLegacyBookingReschedulePayload({
    p_id: 1001,
    carport_id: 302,
    start_time: '2026-06-04 12:00:00',
  });

  assert(reschedule.legacy_booking_id === 1001, 'Legacy reschedule prebook id adaptation failed.');
  assert(reschedule.room_id === 302, 'Legacy reschedule room_id adaptation failed.');

  const slotCalendar = normalizeBookingSlotCalendar(
    {
      booked_ranges: [
        ['2026-06-04 10:00:00', '2026-06-04 11:00:00'],
      ],
    },
    {
      date: '2026-06-04',
      start_at: '2026-06-04 09:00:00',
      slot_count: 4,
      interval_minutes: 30,
    },
  );

  assert(slotCalendar.slots.length === 4, 'Booking slot calendar should synthesize slots[].');
  assert(slotCalendar.slots[2].status === 'sold', 'Booking slot calendar sold status adaptation failed.');

  const detail = normalizeBookingDetailEnvelope({
    id: 88,
    reservation_no: 'PB20260604001',
    status: 2,
    store_name: 'Alpha Store',
    carport_name: 'A08',
    start_time: '06-04 10:00',
    end_time: '06-04 12:00',
    online_amount: '50.00',
    balance_amount: '20.00',
    share_code: 'share-001',
    visitors: [
      {
        visitor_member_id: 3001,
        visitor_nickname: '张三',
      },
    ],
  });

  assert(detail.resource_type === 'booking', 'Booking detail envelope resource_type failed.');
  assert(detail.display.title === 'Alpha Store A08', 'Booking detail display title failed.');
  assert(detail.reservation.actualPayment === '70.00', 'Booking detail actualPayment adaptation failed.');
  assert(detail.share_summary.visitorCount === 1, 'Booking detail share summary visitor count failed.');
}

run();
