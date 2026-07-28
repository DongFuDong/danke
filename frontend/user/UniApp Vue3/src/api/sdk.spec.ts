import {
  authApi,
  benefitApi,
  clearCachedUserProfile,
  clearUserSession,
  http,
  orderApi,
  pointsApi,
  priceApi,
  profileApi,
  readCachedUserProfile,
  roomApi,
  storeApi,
  readUserSession,
  walletApi,
} from './index';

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
  clearUserSession();
  clearCachedUserProfile();
}

function getLastRequest(): RequestCall {
  const request = requestCalls[requestCalls.length - 1];

  if (!request) {
    throw new Error('No request was recorded.');
  }

  return request;
}

async function run(): Promise<void> {
  resetState();

  assert(typeof authApi.wechatLogin === 'function', 'authApi export is missing.');
  assert(typeof profileApi.getProfile === 'function', 'profileApi export is missing.');
  assert(typeof walletApi.listRechargeOrders === 'function', 'walletApi export is missing.');
  assert(typeof benefitApi.verifyThirdPartyCoupon === 'function', 'benefitApi export is missing.');
  assert(typeof pointsApi.signIn === 'function', 'pointsApi export is missing.');
  assert(typeof orderApi.listRenewalRecords === 'function', 'orderApi export is missing.');
  assert(typeof storeApi.list === 'function', 'storeApi export is missing.');
  assert(typeof roomApi.detail === 'function', 'roomApi export is missing.');
  assert(typeof priceApi.preview === 'function', 'priceApi export is missing.');
  assert(typeof http.get === 'function', 'http export is missing.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        token: 'token-1',
        refresh_token: 'refresh-1',
        requires_bind_mobile: false,
        merged: false,
        user: {
          id: 18,
          nickname: 'Tester',
          headimg: '/avatar.png',
          coupon_num: 2,
          integral: 8,
          balance: '9.90',
          total_money: 30,
        },
      },
    },
  });

  const loginSession = await authApi.wechatLogin({
    code: 'wx-code',
    recommend: 66,
    headimg: '/avatar.png',
    nickName: 'Tester',
  });

  const loginRequest = getLastRequest();
  assert(loginRequest.url === '/api/user/auth/wechat-login', 'Wechat login URL mismatch.');
  assert(loginRequest.method === 'POST', 'Wechat login method mismatch.');
  assert((loginRequest.data as Record<string, unknown>).recommend_user_id === 66, 'Wechat login recommend_user_id adaptation failed.');
  assert((loginRequest.data as Record<string, unknown>).avatar_url === '/avatar.png', 'Wechat login avatar adaptation failed.');
  assert((loginRequest.data as Record<string, unknown>).nickname === 'Tester', 'Wechat login nickname adaptation failed.');
  assert(loginSession.token === 'token-1', 'Wechat login session normalization failed.');
  assert(readUserSession().token === 'token-1', 'Wechat login session persistence failed.');
  assert(readCachedUserProfile<Record<string, unknown>>()?.nickname === 'Tester', 'Wechat login profile persistence failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        session_id: 'session-2',
        user_id: 18,
        mobile: null,
        requires_bind_mobile: true,
        user: {
          id: 18,
          nickname: 'Tester',
          headimg: '/avatar.png',
        },
      },
    },
  });

  const bindMobileSession = await authApi.bindMobile({
    code: 'bind-code',
    encryptedData: 'encrypted',
    iv: 'iv-value',
    recommend: 77,
  });

  const bindMobileRequest = getLastRequest();
  assert(bindMobileRequest.url === '/api/user/auth/bind-mobile', 'Bind mobile URL mismatch.');
  assert(bindMobileRequest.method === 'POST', 'Bind mobile method mismatch.');
  assert((bindMobileRequest.data as Record<string, unknown>).encrypted_data === 'encrypted', 'Bind mobile encrypted_data adaptation failed.');
  assert((bindMobileRequest.data as Record<string, unknown>).recommend_user_id === 77, 'Bind mobile recommend adaptation failed.');
  assert(bindMobileSession.requiresBindMobile === true, 'Bind mobile session normalization failed.');
  assert(readUserSession().sessionId === 'session-2', 'Bind mobile session persistence failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        id: 18,
        nickname: 'Updated Name',
        headimg: '/updated.png',
        coupon_num: 3,
        integral: 20,
        balance: '30.50',
        total_money: 50,
      },
    },
  });

  const updatedProfile = await profileApi.updateProfile({
    nickName: 'Updated Name',
    headimg: '/updated.png',
  });

  const profileRequest = getLastRequest();
  assert(profileRequest.url === '/api/user/profile', 'Profile update URL mismatch.');
  assert(profileRequest.method === 'PUT', 'Profile update method mismatch.');
  assert((profileRequest.data as Record<string, unknown>).avatar_url === '/updated.png', 'Profile update avatar adaptation failed.');
  assert(updatedProfile.headimg === '/updated.png', 'Profile update normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            id: 1,
            recharge_order_no: 'RO-1',
            payable_amount: '100',
            gift_amount: '20',
            status: 'PAID',
          },
        ],
        pagination: {
          page: 1,
          limit: 10,
          total: 1,
          total_pages: 1,
        },
      },
    },
  });

  const rechargeOrders = await walletApi.listRechargeOrders({
    page: 1,
    status: 'PAID',
  });

  const rechargeListRequest = getLastRequest();
  assert(rechargeListRequest.url.includes('/api/user/recharge-orders?'), 'Recharge order list URL mismatch.');
  assert(rechargeListRequest.url.includes('page=1'), 'Recharge order list page query missing.');
  assert(rechargeListRequest.url.includes('status=PAID'), 'Recharge order list status query missing.');
  assert(rechargeOrders.items[0].rechargeOrderNo === 'RO-1', 'Recharge order list normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        id: 2,
        recharge_order_no: 'RO-2',
        payable_amount: '88',
        gift_amount: '8',
        status: 'PENDING',
      },
    },
  });

  const createdRechargeOrder = await walletApi.createRechargeOrder({
    recharge_id: 12,
    store_id: 99,
  });

  const createRechargeRequest = getLastRequest();
  assert(createRechargeRequest.url === '/api/user/recharge-orders', 'Recharge create URL mismatch.');
  assert((createRechargeRequest.data as Record<string, unknown>).plan_id === 12, 'Recharge create legacy recharge_id adaptation failed.');
  assert((createRechargeRequest.data as Record<string, unknown>).store_id === 99, 'Recharge create store_id adaptation failed.');
  assert(createdRechargeOrder.rechargeOrderNo === 'RO-2', 'Recharge create normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        items: [],
        pagination: {
          page: 2,
          limit: 20,
          total: 0,
          total_pages: 0,
        },
      },
    },
  });

  await benefitApi.listMemberCards({
    page: 2,
    store_id: 5,
  });

  const memberCardsRequest = getLastRequest();
  assert(memberCardsRequest.url.includes('/api/user/benefits?'), 'Member cards URL mismatch.');
  assert(memberCardsRequest.url.includes('benefit_type=member_card'), 'Member cards benefit_type query missing.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        items: [],
        pagination: {
          page: 1,
          limit: 20,
          total: 0,
          total_pages: 0,
        },
      },
    },
  });

  await benefitApi.listCoupons({
    store_id: 9,
  });

  const couponsRequest = getLastRequest();
  assert(couponsRequest.url.includes('/api/user/benefits?'), 'Coupons URL mismatch.');
  assert(couponsRequest.url.includes('benefit_type=coupon'), 'Coupons benefit_type query missing.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        successful: true,
        status: 'SUCCESS',
        voucher_code: 'MT-001',
        channel_type: 'meituan',
      },
    },
  });

  await benefitApi.verifyThirdPartyCoupon({
    code: 'MT-001',
    id: 88,
    carport_id: 66,
  });

  const verifyRequest = getLastRequest();
  assert(verifyRequest.url === '/api/user/third-party-coupons/verify', 'Third-party verify URL mismatch.');
  assert((verifyRequest.data as Record<string, unknown>).voucher_code === 'MT-001', 'Third-party verify voucher adaptation failed.');
  assert((verifyRequest.data as Record<string, unknown>).store_id === 88, 'Third-party verify store adaptation failed.');
  assert((verifyRequest.data as Record<string, unknown>).platform_id === 66, 'Third-party verify platform adaptation failed.');
  assert(verifyRequest.header['X-Idempotency-Key'] === 'MT-001', 'Third-party verify idempotency key mismatch.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        id: 1,
        sign_date: '2026-06-04',
        streak_days: 3,
        points_awarded: 5,
        already_signed_in: false,
      },
    },
  });

  await pointsApi.signIn({
    occurred_at: '2026-06-04',
  });

  const signInRequest = getLastRequest();
  assert(signInRequest.url === '/api/user/sign-in', 'Sign-in URL mismatch.');
  assert(signInRequest.header['X-Idempotency-Key'] === '2026-06-04', 'Sign-in idempotency key mismatch.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            id: 1,
            store_name: 'Alpha Store',
            cover: '/cover.png',
            effective_status: 'OPEN',
          },
        ],
        pagination: {
          page: 1,
          limit: 20,
          total: 1,
          total_pages: 1,
        },
      },
    },
  });

  const stores = await storeApi.list({
    store_name: 'Alpha',
    typeTab: 1,
  });

  const storeListRequest = getLastRequest();
  assert(storeListRequest.url.includes('/api/user/stores?'), 'Store list URL mismatch.');
  assert(storeListRequest.url.includes('keyword=Alpha'), 'Store list keyword query missing.');
  assert(storeListRequest.url.includes('business_type=1'), 'Store list business type query missing.');
  assert(stores.items[0].storeName === 'Alpha Store', 'Store list normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        id: 9,
        store_name: 'Beta Store',
        effective_status: 'OPEN',
        pics: ['/cover.png'],
      },
    },
  });

  const storeDetail = await storeApi.detail(9);
  const storeDetailRequest = getLastRequest();
  assert(storeDetailRequest.url === '/api/user/stores/9', 'Store detail URL mismatch.');
  assert(storeDetail.storeName === 'Beta Store', 'Store detail normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        valid: true,
        next_open_at: '2026-06-04 10:00:00',
      },
    },
  });

  const hoursValidation = await storeApi.validateBusinessHours(9, {
    typeTab: 2,
    startAt: '2026-06-04 09:00:00',
  });

  const businessHoursRequest = getLastRequest();
  assert(
    businessHoursRequest.url.includes('/api/user/stores/9/business-hours/validate?'),
    'Store business-hours validation URL mismatch.',
  );
  assert(businessHoursRequest.url.includes('business_type=2'), 'Store business-hours validation business_type missing.');
  assert(hoursValidation.valid === true, 'Store business-hours validation normalization failed.');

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
        pagination: {
          page: 1,
          limit: 20,
          total: 1,
          total_pages: 1,
        },
      },
    },
  });

  const rooms = await roomApi.list(9, {
    carport_cate_id: 3,
    status: 'idle',
  });

  const roomListRequest = getLastRequest();
  assert(roomListRequest.url.includes('/api/user/stores/9/rooms?'), 'Room list URL mismatch.');
  assert(roomListRequest.url.includes('category_id=3'), 'Room list category query missing.');
  assert(roomListRequest.url.includes('room_state=idle'), 'Room list state query missing.');
  assert(rooms.items[0].roomName === 'A01', 'Room list normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            carport_cate_id: 5,
            cate_name: 'Billiards',
            carport_num: 8,
          },
        ],
      },
    },
  });

  const categories = await roomApi.categories(9);
  const roomCategoriesRequest = getLastRequest();
  assert(roomCategoriesRequest.url === '/api/user/stores/9/room-categories', 'Room categories URL mismatch.');
  assert(categories.items[0].categoryName === 'Billiards', 'Room categories normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        carport_id: 12,
        carport_name: 'A01',
        carport_cate_name: 'VIP',
        current_price: '68',
      },
    },
  });

  const roomDetail = await roomApi.detail(12);
  const roomDetailRequest = getLastRequest();
  assert(roomDetailRequest.url === '/api/user/rooms/12', 'Room detail URL mismatch.');
  assert(roomDetail.roomName === 'A01', 'Room detail normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        slots: [],
      },
    },
  });

  await roomApi.reservationSlots(12, {
    date: '2026-06-04',
  });

  const slotsRequest = getLastRequest();
  assert(slotsRequest.url.includes('/api/user/rooms/12/reservation-slots?date=2026-06-04'), 'Room reservation slots URL mismatch.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            id: 7,
            plan_name: 'Night Plan',
            pay_amount: '88',
            plan_time: 120,
            free_time: 30,
          },
        ],
      },
    },
  });

  const packagePlans = await priceApi.listPackagePlans(9);
  const packagePlansRequest = getLastRequest();
  assert(packagePlansRequest.url === '/api/user/stores/9/package-price-plans', 'Package price plan URL mismatch.');
  assert(packagePlans.items[0].title === 'Night Plan', 'Package price plan normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        rule_name: 'Current Price',
        current_price: '88',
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

  const pricePreview = await priceApi.preview(12, {
    startTime: '2026-06-04 12:00:00',
    play_time: 90,
    planId: 7,
  });

  const pricePreviewRequest = getLastRequest();
  assert(pricePreviewRequest.url.includes('/api/user/rooms/12/price-preview?'), 'Price preview URL mismatch.');
  assert(pricePreviewRequest.url.includes('start_at=2026-06-04%2012%3A00%3A00'), 'Price preview start query missing.');
  assert(pricePreviewRequest.url.includes('duration_minutes=90'), 'Price preview duration query missing.');
  assert(pricePreview.ruleName === 'Current Price', 'Price preview normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            order_no: 'ORDER-7001',
            status: 'PAID',
            room_name: 'A01',
            store_name: 'Alpha Store',
            amounts: {
              paid_amount: '88.00',
            },
          },
        ],
        meta: {
          current_page: 1,
          page_size: 20,
          total: 1,
          total_pages: 1,
        },
      },
    },
  });

  const userOrders = await orderApi.list({
    status: 'PAID',
    store_id: 9,
  });
  const userOrdersRequest = getLastRequest();
  assert(userOrdersRequest.url.includes('/api/user/orders?'), 'User order list URL mismatch.');
  assert(userOrdersRequest.url.includes('status=PAID'), 'User order status query missing.');
  assert(userOrders.items[0].orderId === 'ORDER-7001', 'User order list normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        detail: {
          order_no: 'ORDER-7001',
          status: 'PAID',
          basic_info: {
            payment_method: 'WECHAT',
          },
          amount_info: {
            paid_amount: '88.00',
          },
          status_timeline: [],
          renewal_records: [],
          refund_records: [],
          event_records: [],
        },
      },
    },
  });

  const userOrderDetail = await orderApi.detail('ORDER-7001');
  const userOrderDetailRequest = getLastRequest();
  assert(userOrderDetailRequest.url === '/api/user/orders/ORDER-7001', 'User order detail URL mismatch.');
  assert(userOrderDetail.order_no === 'ORDER-7001', 'User order detail normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            event_name: 'share_created',
            occurred_at: '2026-06-05 13:20:00',
          },
        ],
      },
    },
  });

  const userEventRecords = await orderApi.listEventRecords('ORDER-7001');
  const userEventRecordsRequest = getLastRequest();
  assert(userEventRecordsRequest.url === '/api/user/orders/ORDER-7001/event-records', 'User event records URL mismatch.');
  assert(userEventRecords[0].event_name === 'share_created', 'User event record normalization failed.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            share_code: 'SHARE-7001',
            status: 'ACTIVE',
          },
        ],
      },
    },
  });

  const userShareRecords = await orderApi.listShareRecords('ORDER-7001');
  const userShareRecordsRequest = getLastRequest();
  assert(userShareRecordsRequest.url === '/api/user/orders/ORDER-7001/share-records', 'User share records URL mismatch.');
  assert(userShareRecords[0].share_code === 'SHARE-7001', 'User share records normalization failed.');

  authApi.logout();
  assert(!readUserSession().token, 'Logout did not clear user session.');
  assert(readCachedUserProfile<Record<string, unknown>>() === null, 'Logout did not clear cached profile.');
}

void run();
