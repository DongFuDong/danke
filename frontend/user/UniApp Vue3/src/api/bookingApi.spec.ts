import {
  bookingApi,
  clearBookingShareContext,
  type BookingDetailEnvelope,
  type BookingShareContext,
  readBookingShareContext,
  readBookingShareToken,
  type BookingShareLink,
} from './index';
import { ApiError } from './http';
import { resolveOrderNoFromBookingAction } from '@/utils/bookingFlow';

type MockSuccessResponse = {
  statusCode: number;
  data: unknown;
};

type MockFailureResponse = {
  fail: true;
  error: unknown;
};

type MockResponse = MockSuccessResponse | MockFailureResponse;

interface RequestCall {
  url: string;
  method: string;
  data: unknown;
  header: Record<string, string>;
}

function assert(condition: boolean, message: string): void {
  if (!condition) {
    throw new Error(message);
  }
}

const requestQueue: MockResponse[] = [];
const requestCalls: RequestCall[] = [];
const storage = new Map<string, unknown>();

(globalThis as { uni?: unknown }).uni = {
  request(options: {
    url: string;
    method: string;
    data?: unknown;
    header?: Record<string, string>;
    success?: (response: { statusCode: number; data: unknown }) => void;
    fail?: (error: unknown) => void;
  }) {
    requestCalls.push({
      url: options.url,
      method: options.method,
      data: options.data,
      header: options.header || {},
    });

    const next = requestQueue.shift();

    if (!next) {
      throw new Error(`No mocked response prepared for ${options.method} ${options.url}`);
    }

    if ('fail' in next) {
      options.fail?.(next.error);
      return;
    }

    options.success?.({
      statusCode: next.statusCode,
      data: next.data,
    });
  },
  getStorageSync(key: string) {
    return storage.get(key);
  },
  setStorageSync(key: string, value: unknown) {
    storage.set(key, value);
  },
  removeStorageSync(key: string) {
    storage.delete(key);
  },
};

function enqueueResponse(response: MockResponse): void {
  requestQueue.push(response);
}

function resetState(): void {
  requestQueue.length = 0;
  requestCalls.length = 0;
  storage.clear();
  clearBookingShareContext();
}

function getLastRequest(): RequestCall {
  const request = requestCalls[requestCalls.length - 1];

  if (!request) {
    throw new Error('No request was recorded.');
  }

  return request;
}

function createReadonlyContext(): BookingShareContext {
  return {
    shareToken: 'share-token-1',
    shareCode: 'share-code-1',
    reservationNo: 'RSV-1',
    resourceType: 'booking',
    readonly: true,
  };
}

function createReservationDetail(overrides: Record<string, unknown> = {}): Record<string, unknown> {
  return {
    reservation_no: 'RSV-1',
    status: 2,
    store_name: 'Alpha Store',
    carport_name: 'A08',
    start_time: '2026-06-04 10:00:00',
    end_time: '2026-06-04 12:00:00',
    online_amount: '50.00',
    balance_amount: '20.00',
    share_code: 'share-code-1',
    ...overrides,
  };
}

async function run(): Promise<void> {
  resetState();

  assert(typeof bookingApi.getBookableRooms === 'function', 'bookingApi export is missing.');
  assert(typeof bookingApi.visitBookingShareLink === 'function', 'visitBookingShareLink export is missing.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            carport_id: 12,
            carport_name: 'A01',
            carport_cate_name: 'VIP',
            status: 'idle',
          },
        ],
      },
    },
  });

  const roomCards = await bookingApi.getBookableRooms(9, {
    carport_cate_id: 3,
    status: 'idle',
  });

  const roomRequest = getLastRequest();
  assert(roomRequest.url.includes('/api/user/stores/9/rooms?'), 'Booking room list URL mismatch.');
  assert(roomRequest.url.includes('category_id=3'), 'Booking room list category query missing.');
  assert(roomCards.items[0].roomName === 'A01', 'Booking room card normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        booked_ranges: [['2026-06-04 10:00:00', '2026-06-04 11:00:00']],
      },
    },
  });

  const slotCalendar = await bookingApi.getRoomAvailableSlots(12, {
    date: '2026-06-04',
    start_at: '2026-06-04 09:00:00',
    slot_count: 4,
    interval_minutes: 30,
  });

  const slotRequest = getLastRequest();
  assert(slotRequest.url.includes('/api/user/rooms/12/reservation-slots?'), 'Booking slot URL mismatch.');
  assert(slotCalendar.slots.length === 4, 'Booking slot calendar should expose clickable slots[].');
  assert(slotCalendar.slots[2].status === 'sold', 'Booking slot sold adaptation failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        rule_name: 'Current Price',
        current_price: '88',
        total_amount: '108',
        segments: [
          {
            start: '00:00:00',
            end: '12:00:00',
            price: '88',
            deposit_amount: '100',
            minimum_charge_amount: '30',
            minimum_charge_duration_seconds: 3600,
          },
        ],
      },
    },
  });

  const preview = await bookingApi.previewBookingPrice(12, {
    startTime: '2026-06-04 12:00:00',
    play_time: 90,
    planId: 7,
  });

  const previewRequest = getLastRequest();
  assert(previewRequest.url.includes('/api/user/rooms/12/price-preview?'), 'Booking price preview URL mismatch.');
  assert(previewRequest.url.includes('duration_minutes=90'), 'Booking price preview duration query missing.');
  assert(preview.totalAmount === 108, 'Booking price preview normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: createReservationDetail({
        reservation_no: 'RSV-2',
      }),
    },
  });

  await bookingApi.createBooking({
    store_id: 9,
    carport_id: 18,
    start_time: '2026-06-04 10:00:00',
    end_time: '2026-06-04 12:00:00',
    plan_id: 7,
  });

  const createRequest = getLastRequest();
  assert(createRequest.url === '/api/user/reservations', 'Create booking URL mismatch.');
  assert((createRequest.data as Record<string, unknown>).room_id === 18, 'Create booking room adaptation failed.');
  assert((createRequest.data as Record<string, unknown>).package_plan_id === 7, 'Create booking plan adaptation failed.');
  assert(!createRequest.url.includes('/prebook/save'), 'Create booking should not use legacy /prebook/save.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        items: [createReservationDetail()],
        pagination: {
          page: 1,
          limit: 20,
          total: 1,
          total_pages: 1,
        },
      },
    },
  });

  const reservationList = await bookingApi.getBookingList({
    page: 1,
    status: 'BOOKED',
  });

  const listRequest = getLastRequest();
  assert(listRequest.url.includes('/api/user/reservations?'), 'Booking list URL mismatch.');
  assert(listRequest.url.includes('status=BOOKED'), 'Booking list status query missing.');
  assert(!listRequest.url.includes('/prebook/list'), 'Booking list should not use legacy /prebook/list.');
  assert(reservationList.items[0].reservationNo === 'RSV-1', 'Booking list normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: createReservationDetail({
        share_token: 'share-token-2',
      }),
    },
  });

  const detail = await bookingApi.getBookingDetail('RSV-1');
  const detailRequest = getLastRequest();
  assert(detailRequest.url === '/api/user/reservations/RSV-1', 'Booking detail URL mismatch.');
  assert(detail.resource_type === 'booking', 'Booking detail resource_type adaptation failed.');
  assert(detail.display.title === 'Alpha Store A08', 'Booking detail display adaptation failed.');
  assert(readBookingShareToken() === 'share-token-2', 'Booking detail should persist share token from response.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: createReservationDetail({
        reservation_no: 'RSV-3',
        status: 3,
      }),
    },
  });

  await bookingApi.startBooking('RSV-3');
  const startRequest = getLastRequest();
  assert(startRequest.url === '/api/user/reservations/RSV-3/start', 'Start booking URL mismatch.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: createReservationDetail({
        reservation_no: 'RSV-4',
        status: 0,
      }),
    },
  });

  await bookingApi.cancelBooking('RSV-4', {
    reason: 'change_plan',
  });
  const cancelRequest = getLastRequest();
  assert(cancelRequest.url === '/api/user/reservations/RSV-4/cancel', 'Cancel booking URL mismatch.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: createReservationDetail({
        reservation_no: 'RSV-5',
      }),
    },
  });

  await bookingApi.previewBookingReschedule('RSV-5', {
    p_id: 999,
    carport_id: 35,
    start_time: '2026-06-04 13:00:00',
  });

  const previewRescheduleRequest = getLastRequest();
  assert(
    previewRescheduleRequest.url === '/api/user/reservations/RSV-5/reschedule-previews',
    'Preview reschedule URL mismatch.',
  );
  assert(
    (previewRescheduleRequest.data as Record<string, unknown>).legacy_booking_id === 999,
    'Preview reschedule legacy booking id adaptation failed.',
  );

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: createReservationDetail({
        reservation_no: 'RSV-5',
      }),
    },
  });

  await bookingApi.confirmBookingReschedule('RSV-5', {
    prebook_id: 1000,
    carport_id: 36,
  });

  const confirmRescheduleRequest = getLastRequest();
  assert(
    confirmRescheduleRequest.url === '/api/user/reservations/RSV-5/reschedules',
    'Confirm reschedule URL mismatch.',
  );
  assert(
    (confirmRescheduleRequest.data as Record<string, unknown>).legacy_booking_id === 1000,
    'Confirm reschedule legacy booking id adaptation failed.',
  );
  assert(!confirmRescheduleRequest.url.includes('/prebook/reschedule'), 'Reschedule should not use legacy /prebook/reschedule.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: createReservationDetail({
        reservation_no: 'RSV-6',
        order_id: 'GO-6',
      }),
    },
  });

  await bookingApi.previewBookingRenew('RSV-6', {
    order_id: 'GO-6',
    carport_id: 22,
    play_type: 1,
  });

  const previewRenewRequest = getLastRequest();
  assert(
    previewRenewRequest.url === '/api/user/reservations/RSV-6/renew-previews',
    'Preview renewal URL mismatch.',
  );
  assert((previewRenewRequest.data as Record<string, unknown>).order_id === 'GO-6', 'Preview renewal order_id adaptation failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: createReservationDetail({
        reservation_no: 'RSV-6',
        order_id: 'GO-6',
      }),
    },
  });

  await bookingApi.createBookingRenewal('RSV-6', {
    order_id: 'GO-6',
    card_id: 8,
  });

  const renewRequest = getLastRequest();
  assert(renewRequest.url === '/api/user/reservations/RSV-6/renewals', 'Create renewal URL mismatch.');
  assert(!renewRequest.url.includes('/indent/orderRenew'), 'Create renewal should not use legacy /indent/orderRenew.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        payment_intent: {
          id: 'pay-1',
        },
      },
    },
  });

  await bookingApi.createBookingPayment('RSV-7', {
    pay_type: 2,
    payer_id: 18,
  });

  const paymentRequest = getLastRequest();
  assert(paymentRequest.url === '/api/user/payments', 'Create booking payment URL mismatch.');
  assert((paymentRequest.data as Record<string, unknown>).resource_type === 'booking', 'Booking payment resource_type mismatch.');
  assert((paymentRequest.data as Record<string, unknown>).channel === 'balance', 'Booking payment channel adaptation failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        payment_intent: {
          id: 'pay-2',
        },
      },
    },
  });

  await bookingApi.createBookingRenewalPayment('RSV-7', {
    pay_type: 1,
  });

  const renewalPaymentRequest = getLastRequest();
  assert(
    (renewalPaymentRequest.data as Record<string, unknown>).resource_type === 'booking_renewal',
    'Renewal payment resource_type mismatch.',
  );

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        share_code: 'share-code-7',
        share_path: '/pages/subpackage1/order/orderDetail?share_code=share-code-7',
        reservation_no: 'RSV-7',
      },
    },
  });

  const shareAction = await bookingApi.createBookingShareLink('RSV-7', {
    expireHours: 24,
  });

  const createShareRequest = getLastRequest();
  assert(
    createShareRequest.url === '/api/user/reservations/RSV-7/share-links',
    'Create booking share link URL mismatch.',
  );
  assert((createShareRequest.data as Record<string, unknown>).expire_hours === 24, 'Create share expire_hours adaptation failed.');
  assert((shareAction.shareLink as BookingShareLink).shareCode === 'share-code-7', 'Create share link normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            visitor_member_id: 3001,
            visitor_nickname: 'Visitor A',
          },
        ],
      },
    },
  });

  const visitorList = await bookingApi.getBookingShareVisitors('RSV-7');
  const visitorsRequest = getLastRequest();
  assert(
    visitorsRequest.url === '/api/user/reservations/RSV-7/share-visitors',
    'Booking share visitors URL mismatch.',
  );
  assert(visitorList.items[0].visitor_member_id === 3001, 'Booking share visitor normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        visitor: {
          visitor_member_id: 3001,
          visitor_nickname: 'Visitor A',
        },
      },
    },
  });

  await bookingApi.removeBookingShareVisitor('RSV-7', 3001);
  const removeVisitorRequest = getLastRequest();
  assert(
    removeVisitorRequest.url === '/api/user/reservations/RSV-7/share-visitors/3001',
    'Remove booking share visitor URL mismatch.',
  );
  assert(!removeVisitorRequest.url.includes('/order_share/remove_visitor'), 'Remove visitor should not use legacy /order_share/remove_visitor.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        cancelled: true,
      },
    },
  });

  await bookingApi.cancelBookingShareLink('RSV-7');
  const cancelShareRequest = getLastRequest();
  assert(
    cancelShareRequest.url === '/api/user/reservations/RSV-7/share-links',
    'Cancel booking share link URL mismatch.',
  );

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        share_code: 'share-visit-1',
        share_token: 'share-token-visit-1',
        reservation_no: 'RSV-VISIT-1',
      },
    },
  });

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: createReservationDetail({
        reservation_no: 'RSV-VISIT-1',
        share_token: 'share-token-visit-1',
      }),
    },
  });

  const visitAction = await bookingApi.visitBookingShareLink({
    share_code: 'share-visit-1',
    order_id: 'GO-VISIT-1',
  });

  const recentShareRequests = requestCalls.slice(-2);
  assert(recentShareRequests.length === 2, 'Visit share link should create two requests.');
  assert(recentShareRequests[0].url === '/api/user/reservation-share-visits', 'Visit share link URL mismatch.');
  assert(
    (recentShareRequests[0].data as Record<string, unknown>).share_code === 'share-visit-1',
    'Visit share link share_code adaptation failed.',
  );
  const readonlyDetailRequest = getLastRequest();
  assert(readonlyDetailRequest.url === '/api/user/reservations/RSV-VISIT-1', 'Visit share link should fetch readonly detail.');
  assert(readonlyDetailRequest.header['X-Share-Token'] === 'share-token-visit-1', 'Readonly detail share token header missing.');
  assert((visitAction.detail as BookingDetailEnvelope).share_summary.readonly === true, 'Visit share detail should be readonly.');
  assert(readBookingShareContext()?.shareToken === 'share-token-visit-1', 'Visit share should persist share context.');

  resetState();
  storage.set('supereggshell-booking-share-context', createReadonlyContext());

  let readonlyError: unknown;

  try {
    await bookingApi.cancelBooking('RSV-1');
  } catch (error) {
    readonlyError = error;
  }

  assert(readonlyError instanceof ApiError, 'Readonly share write should throw ApiError.');
  assert((readonlyError as ApiError).code === 46051, 'Readonly share write error code mismatch.');
  assert(requestCalls.length === 0, 'Readonly share write should be blocked before request dispatch.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: createReservationDetail({
        reservation_no: 'RSV-1',
      }),
    },
  });

  const readonlyDetail = await bookingApi.getBookingDetail('RSV-1');
  const readonlyRequest = getLastRequest();
  assert(readonlyRequest.header['X-Share-Token'] === 'share-token-1', 'Stored readonly share token header missing.');
  assert(readonlyDetail.share_summary.share_token === 'share-token-1', 'Readonly detail should expose stored share token.');

  const resolvedOrderNo = resolveOrderNoFromBookingAction({
    reservation: {
      reservationNo: 'RSV-ORDER',
      reservation_no: 'RSV-ORDER',
      orderId: 'ORDER-9001',
      order_id: 'ORDER-9001',
      status: 'PENDING_PAYMENT',
      statusText: '待支付',
      status_text: '待支付',
      available_actions: [],
      legacy: {
        status_text: '待支付',
        statusText: '待支付',
      },
    },
  });
  assert(resolvedOrderNo === 'ORDER-9001', 'Booking action should resolve order number from reservation payload.');
}

void run();
