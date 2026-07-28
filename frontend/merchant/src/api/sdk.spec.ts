import {
  boardApi,
  clearMerchantSession,
  deviceApi,
  http,
  collabApi,
  cleaningApi,
  merchantOrderApi,
  merchantReservationApi,
  priceRuleApi,
  readMerchantSession,
  roomApi,
  roomStateApi,
  saveMerchantSession,
  statisticApi,
  storeApi,
  walletApi,
} from './index';

type MockSuccessResponse = {
  ok: boolean;
  status: number;
  statusText: string;
  payload: unknown;
};

interface FetchCall {
  url: string;
  method: string;
  body?: string;
  headers: Record<string, string>;
}

function assert(condition: boolean, message: string): void {
  if (!condition) {
    throw new Error(message);
  }
}

const requestQueue: MockSuccessResponse[] = [];
const fetchCalls: FetchCall[] = [];
const storage = new Map<string, string>();

(globalThis as { localStorage?: Storage }).localStorage = {
  getItem(key: string) {
    return storage.get(key) ?? null;
  },
  setItem(key: string, value: string) {
    storage.set(key, value);
  },
  removeItem(key: string) {
    storage.delete(key);
  },
  clear() {
    storage.clear();
  },
  key(index: number) {
    return Array.from(storage.keys())[index] ?? null;
  },
  get length() {
    return storage.size;
  },
} as Storage;

(globalThis as { fetch?: unknown }).fetch = async (input: RequestInfo | URL, init?: RequestInit) => {
  fetchCalls.push({
    url: String(input),
    method: init?.method || 'GET',
    body: typeof init?.body === 'string' ? init.body : undefined,
    headers: (init?.headers || {}) as Record<string, string>,
  });

  const next = requestQueue.shift();

  if (!next) {
    throw new Error(`No mocked merchant response prepared for ${String(input)}`);
  }

  return {
    ok: next.ok,
    status: next.status,
    statusText: next.statusText,
    headers: {
      get(name: string) {
        return name.toLowerCase() === 'content-type' ? 'application/json' : null;
      },
    },
    async json() {
      return next.payload;
    },
    async text() {
      return JSON.stringify(next.payload);
    },
  } as Response;
};

function enqueueResponse(response: MockSuccessResponse): void {
  requestQueue.push(response);
}

function resetState(): void {
  requestQueue.length = 0;
  fetchCalls.length = 0;
  storage.clear();
  clearMerchantSession();
}

function getLastRequest(): FetchCall {
  const request = fetchCalls[fetchCalls.length - 1];

  if (!request) {
    throw new Error('No merchant request was recorded.');
  }

  return request;
}

async function run(): Promise<void> {
  resetState();

  assert(typeof storeApi.current === 'function', 'merchant storeApi export is missing.');
  assert(typeof roomApi.detail === 'function', 'merchant roomApi export is missing.');
  assert(typeof roomStateApi.lock === 'function', 'merchant roomStateApi export is missing.');
  assert(typeof priceRuleApi.listSegmentRules === 'function', 'merchant priceRuleApi export is missing.');
  assert(typeof boardApi.rooms === 'function', 'merchant boardApi export is missing.');
  assert(typeof merchantOrderApi.listRenewalRecords === 'function', 'merchant merchantOrderApi export is missing.');
  assert(typeof merchantReservationApi.cancelReservation === 'function', 'merchant merchantReservationApi export is missing.');
  assert(typeof deviceApi.getPublicDeviceDetail === 'function', 'merchant deviceApi export is missing.');
  assert(typeof walletApi.listLedger === 'function', 'merchant walletApi export is missing.');
  assert(typeof statisticApi.getIndexTotals === 'function', 'merchant statisticApi export is missing.');
  assert(typeof collabApi.getCleaningStaffDetail === 'function', 'merchant collabApi export is missing.');
  assert(typeof cleaningApi.getTaskDetail === 'function', 'merchant cleaningApi export is missing.');
  assert(typeof http.get === 'function', 'merchant http export is missing.');

  saveMerchantSession({
    token: 'merchant-token',
    current_store_id: 9,
  });

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        store_name: 'Merchant Store',
        authList: ['24', '25'],
      },
    },
  });

  const currentStore = await storeApi.current();
  const currentStoreRequest = getLastRequest();
  assert(currentStoreRequest.url === '/api/merchant/current-store', 'Merchant current store URL mismatch.');
  assert(currentStore.storeName === 'Merchant Store', 'Merchant current store normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        stat: {
          total: 10,
          idle: 4,
          in_use: 3,
          cleaning: 2,
          maintenance: 1,
        },
      },
    },
  });

  const dashboard = await storeApi.dashboard(9);
  const dashboardRequest = getLastRequest();
  assert(dashboardRequest.url === '/api/merchant/stores/9/dashboard', 'Merchant dashboard URL mismatch.');
  assert(dashboard.inUse === 3, 'Merchant dashboard normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        store_name: 'Merchant Store',
        auth_list: ['24'],
      },
    },
  });

  const updatedStore = await storeApi.update(9, {
    storeName: 'Merchant Store',
    phone: '13800138000',
  });

  const updateStoreRequest = getLastRequest();
  assert(updateStoreRequest.url === '/api/merchant/stores/9', 'Merchant store update URL mismatch.');
  assert(updateStoreRequest.method === 'PATCH', 'Merchant store update method mismatch.');
  assert(updateStoreRequest.headers['X-Store-Id'] === '9', 'Merchant store update store header mismatch.');
  assert(JSON.parse(updateStoreRequest.body || '{}').store_name === 'Merchant Store', 'Merchant store update payload adaptation failed.');
  assert(updatedStore.storeName === 'Merchant Store', 'Merchant store update normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            room: {
              carport_id: 12,
              carport_name: 'A01',
              carport_cate_name: 'VIP',
              status: 'idle',
            },
            available_actions: ['lock_room'],
          },
        ],
      },
    },
  });

  const boardRooms = await roomApi.board(9, {
    carport_cate_id: 3,
    status: 'idle',
  });

  const boardRoomsRequest = getLastRequest();
  assert(boardRoomsRequest.url.includes('/api/merchant/stores/9/rooms?'), 'Merchant room list URL mismatch.');
  assert(boardRoomsRequest.url.includes('category_id=3'), 'Merchant room list category query missing.');
  assert(boardRooms.items[0].roomName === 'A01', 'Merchant room list normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        room: {
          carport_id: 12,
          carport_name: 'A01',
          status: 'locked',
        },
      },
    },
  });

  const roomDetail = await roomApi.detail(12);
  const roomDetailRequest = getLastRequest();
  assert(roomDetailRequest.url === '/api/merchant/rooms/12', 'Merchant room detail URL mismatch.');
  assert(roomDetail.roomName === 'A01', 'Merchant room detail normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        carport_cate_id: 5,
        cate_name: '台球大厅',
      },
    },
  });

  await roomApi.createCategory(9, {
    cate_name: '台球大厅',
  });

  const createCategoryRequest = getLastRequest();
  assert(createCategoryRequest.url === '/api/merchant/stores/9/room-categories', 'Merchant create category URL mismatch.');
  assert(JSON.parse(createCategoryRequest.body || '{}').category_name === '台球大厅', 'Merchant create category payload adaptation failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        room: {
          carport_id: 12,
          carport_name: 'A01',
          status: 'locked',
        },
      },
    },
  });

  await roomStateApi.unlock(12, 'resume sale');
  const roomStateRequest = getLastRequest();
  assert(roomStateRequest.url === '/api/merchant/rooms/12/state-transitions', 'Merchant room state URL mismatch.');
  assert(JSON.parse(roomStateRequest.body || '{}').action === 'unlock_room', 'Merchant room state action mismatch.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        rule_name: 'Night Rule',
        segments: [
          {
            start: '00:00:00',
            end: '12:00:00',
            price: '68',
            deposit_amount: '100',
            minimum_charge_amount: '30',
            minimum_charge_duration_seconds: 3600,
          },
        ],
      },
    },
  });

  const segmentRules = await priceRuleApi.listSegmentRules(5);
  const segmentRulesRequest = getLastRequest();
  assert(segmentRulesRequest.url === '/api/merchant/room-categories/5/segment-price-rules', 'Merchant segment price rule URL mismatch.');
  assert(segmentRules.ruleName === 'Night Rule', 'Merchant segment price rule normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            plan_name: 'Night Plan',
            pay_amount: '88',
            plan_time: 120,
            free_time: 30,
          },
        ],
      },
    },
  });

  const packagePlans = await priceRuleApi.listPackagePricePlans(9);
  const packagePlansRequest = getLastRequest();
  assert(packagePlansRequest.url === '/api/merchant/stores/9/package-price-plans', 'Merchant package price plan URL mismatch.');
  assert(packagePlans.items[0].title === 'Night Plan', 'Merchant package price plan normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            room: {
              carport_id: 12,
              carport_name: 'A01',
              status: 'idle',
            },
          },
        ],
      },
    },
  });

  const boardApiRooms = await boardApi.rooms(9);
  const boardApiRoomsRequest = getLastRequest();
  assert(boardApiRoomsRequest.url === '/api/merchant/stores/9/rooms', 'Merchant boardApi rooms URL mismatch.');
  assert(boardApiRooms.items[0].carportName === 'A01', 'Merchant boardApi rooms normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            order_no: 'ORDER-9001',
            order_type: 'ROOM',
            status: 'IN_USE',
            room_name: 'A01',
            store_name: 'Merchant Store',
            amounts: {
              payable_amount: '88.00',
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

  const merchantOrders = await merchantOrderApi.list({
    order_type: 'ROOM',
    payment_method: 'WECHAT',
  });
  const merchantOrdersRequest = getLastRequest();
  assert(merchantOrdersRequest.url.includes('/api/merchant/orders?'), 'Merchant order list URL mismatch.');
  assert(merchantOrdersRequest.url.includes('order_type=ROOM'), 'Merchant order_type query missing.');
  assert(merchantOrders.items[0].orderId === 'ORDER-9001', 'Merchant order list normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        detail: {
          order_no: 'ORDER-9001',
          order_type: 'ROOM',
          status: 'IN_USE',
          basic_info: {
            payment_method: 'WECHAT',
          },
          amount_info: {
            payable_amount: '88.00',
          },
          status_timeline: [],
          renewal_records: [],
          refund_records: [],
          event_records: [],
          device_actions: [],
          share_visitors: [],
        },
      },
    },
  });

  const merchantOrderDetail = await merchantOrderApi.detail('ORDER-9001');
  const merchantOrderDetailRequest = getLastRequest();
  assert(merchantOrderDetailRequest.url === '/api/merchant/orders/ORDER-9001', 'Merchant order detail URL mismatch.');
  assert(merchantOrderDetail.order_no === 'ORDER-9001', 'Merchant order detail normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            renewal_no: 'RN-9001',
            status: 'PAID',
          },
        ],
      },
    },
  });

  const renewalRecords = await merchantOrderApi.listRenewalRecords('ORDER-9001');
  const renewalRecordsRequest = getLastRequest();
  assert(renewalRecordsRequest.url === '/api/merchant/orders/ORDER-9001/renewals', 'Merchant renewals URL mismatch.');
  assert(renewalRecords[0].renewal_no === 'RN-9001', 'Merchant renewals normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            share_code: 'SHARE-9001',
            status: 'ACTIVE',
          },
        ],
      },
    },
  });

  const shareRecords = await merchantOrderApi.listShareRecords('ORDER-9001');
  const shareRecordsRequest = getLastRequest();
  assert(shareRecordsRequest.url === '/api/merchant/orders/ORDER-9001/share-records', 'Merchant share records URL mismatch.');
  assert(shareRecords[0].share_code === 'SHARE-9001', 'Merchant share record normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      msg: 'cancel success',
      data: {},
    },
  });

  await merchantReservationApi.cancelReservation('7788');
  const cancelReservationRequest = getLastRequest();
  assert(cancelReservationRequest.url === '/api/merchant/orders/7788/cancel-reservation', 'Merchant cancel reservation URL mismatch.');
  const cancelReservationBody = JSON.parse(cancelReservationRequest.body || '{}');
  assert(cancelReservationBody.prebook_id === '7788' || cancelReservationBody.prebook_id === 7788, 'Merchant cancel reservation payload prebook_id mismatch.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: [
        { id: 2, text: '灯光' },
        { id: 3, text: '空调' },
      ],
    },
  });

  const publicDeviceTypes = await deviceApi.getPublicDeviceTypes({ lable: 'text' }, { storeId: '9' });
  const publicDeviceTypesRequest = getLastRequest();
  assert(publicDeviceTypesRequest.url === '/api/merchant/devices/public-types?lable=text', 'Merchant public device types URL mismatch.');
  assert(Array.isArray(publicDeviceTypes), 'Merchant public device types payload shape mismatch.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        id: 11,
        name: '大厅灯光',
        lockNo: 'LIGHT-11',
        type: 2,
        typeS: '灯光',
      },
    },
  });

  const publicDeviceDetail = await deviceApi.getPublicDeviceDetail({ id: 11 }, { storeId: '9' });
  const publicDeviceDetailRequest = getLastRequest();
  assert(publicDeviceDetailRequest.url === '/api/merchant/devices/11/detail?id=11', 'Merchant public device detail URL mismatch.');
  assert(publicDeviceDetail.name === '大厅灯光', 'Merchant public device detail normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {},
    },
  });

  await deviceApi.savePublicDevice({
    id: 11,
    name: '大厅灯光',
    lock_no: 'LIGHT-11',
    type: 2,
    store_id: 9,
  }, { storeId: '9' });
  const savePublicDeviceRequest = getLastRequest();
  assert(savePublicDeviceRequest.url === '/api/merchant/devices/public/save', 'Merchant public device save URL mismatch.');
  assert(JSON.parse(savePublicDeviceRequest.body || '{}').lock_no === 'LIGHT-11', 'Merchant public device save payload mismatch.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        id: 22,
        name: '前厅门禁',
        deviceNo: 'ACCESS-22',
        deviceId: '门禁-22',
      },
    },
  });

  const accessDeviceDetail = await deviceApi.getAccessDeviceDetail({ id: 22 }, { storeId: '9' });
  const accessDeviceDetailRequest = getLastRequest();
  assert(accessDeviceDetailRequest.url === '/api/merchant/devices/22/detail?id=22', 'Merchant access device detail URL mismatch.');
  assert(accessDeviceDetail.name === '前厅门禁', 'Merchant access device detail normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {},
    },
  });

  await deviceApi.saveAccessDevice({
    id: 22,
    name: '前厅门禁',
    prd_type: 1,
    device_no: 'ACCESS-22',
    device_id: '门禁-22',
    store_id: 9,
  }, { storeId: '9' });
  const saveAccessDeviceRequest = getLastRequest();
  assert(saveAccessDeviceRequest.url === '/api/merchant/devices/access/save', 'Merchant access device save URL mismatch.');
  assert(JSON.parse(saveAccessDeviceRequest.body || '{}').device_no === 'ACCESS-22', 'Merchant access device save payload mismatch.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        id: 33,
        name: 'A01 监控',
        sn: 'VIDEO-33',
        platform: 'hikcloud',
        deviceSerial: 'SERIAL-33',
      },
    },
  });

  const videoDeviceDetail = await deviceApi.getVideoDeviceDetail({ id: 33 }, { storeId: '9' });
  const videoDeviceDetailRequest = getLastRequest();
  assert(videoDeviceDetailRequest.url === '/api/merchant/devices/33/detail?id=33', 'Merchant video device detail URL mismatch.');
  assert(videoDeviceDetail.name === 'A01 监控', 'Merchant video device detail normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {},
    },
  });

  await deviceApi.saveVideoDevice({
    id: 33,
    name: 'A01 监控',
    sn: 'VIDEO-33',
    platform: 'hikcloud',
    deviceSerial: 'SERIAL-33',
    store_id: 9,
  }, { storeId: '9' });
  const saveVideoDeviceRequest = getLastRequest();
  assert(saveVideoDeviceRequest.url === '/api/merchant/devices/video/save', 'Merchant video device save URL mismatch.');
  assert(JSON.parse(saveVideoDeviceRequest.body || '{}').platform === 'hikcloud', 'Merchant video device save payload mismatch.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        id: 44,
        sn: 'MONITOR-44',
        username: 'admin',
      },
    },
  });

  const monitorDetail = await deviceApi.getMonitorEditDetail({ id: 44 }, { storeId: '9' });
  const monitorDetailRequest = getLastRequest();
  assert(monitorDetailRequest.url === '/api/merchant/devices/44/detail?id=44', 'Merchant monitor detail URL mismatch.');
  assert(monitorDetail.sn === 'MONITOR-44', 'Merchant monitor detail normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {},
    },
  });

  await deviceApi.saveMonitor({
    id: 44,
    sn: 'MONITOR-44',
    username: 'admin',
    store_id: 9,
  }, { storeId: '9' });
  const saveMonitorRequest = getLastRequest();
  assert(saveMonitorRequest.url === '/api/merchant/devices/monitor/save', 'Merchant monitor save URL mismatch.');
  assert(JSON.parse(saveMonitorRequest.body || '{}').sn === 'MONITOR-44', 'Merchant monitor save payload mismatch.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      balance: '1288.00',
      withdrawBalance: '888.00',
      config: {
        withdrawMinMoney: '10',
        withdrawMaxMoney: '2000',
      },
    },
  });

  const walletSummary = await walletApi.getWalletSummary({}, { storeId: '9' });
  const walletSummaryRequest = getLastRequest();
  assert(walletSummaryRequest.url === '/api/merchant/finance/wallet-summary', 'Merchant wallet summary URL mismatch.');
  assert(walletSummaryRequest.headers['X-Store-Id'] === '9', 'Merchant wallet summary store header mismatch.');
  assert(walletSummary.withdrawBalance === '888.00', 'Merchant wallet summary normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      items: [
        {
          id: 1,
          amount: '88.00',
          type: '收入',
          remark: '房费结算',
          created_at: '2026-06-13 10:00:00',
        },
      ],
      meta: {
        current_page: 1,
        page_size: 20,
        total: 3,
        total_pages: 2,
      },
    },
  });

  const walletLedger = await walletApi.listLedger({ page: 1, page_size: 20 }, { storeId: '9' });
  const walletLedgerRequest = getLastRequest();
  assert(walletLedgerRequest.url.includes('/api/merchant/finance/ledger?'), 'Merchant wallet ledger URL mismatch.');
  assert(walletLedgerRequest.url.includes('page=1'), 'Merchant wallet ledger page query missing.');
  assert(walletLedger.meta.total_pages === 2, 'Merchant wallet ledger meta normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      items: [
        {
          id: 8,
          amount: '200.00',
          status: '审核中',
          created_at: '2026-06-13 11:00:00',
        },
      ],
      meta: {
        current_page: 1,
        page_size: 20,
        total: 1,
        total_pages: 1,
      },
    },
  });

  const withdrawRequests = await walletApi.listWithdrawRequests({ page: 1, page_size: 20 }, { storeId: '9' });
  const withdrawRequestsRequest = getLastRequest();
  assert(withdrawRequestsRequest.url.includes('/api/merchant/finance/withdraw-requests?'), 'Merchant withdraw request URL mismatch.');
  assert(withdrawRequests.items[0].amount === '200.00', 'Merchant withdraw request normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      id: 99,
      message: 'success',
    },
  });

  await walletApi.createWithdrawRequest({
    amount: 200,
    money: 200,
    remark: '店长提现',
  }, { storeId: '9' });
  const createWithdrawRequest = getLastRequest();
  assert(createWithdrawRequest.url === '/api/merchant/withdraw-requests', 'Merchant create withdraw URL mismatch.');
  assert(JSON.parse(createWithdrawRequest.body || '{}').money === 200, 'Merchant create withdraw payload mismatch.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        total_com_money: '1288.00',
        total_withdraw_money: '188.00',
        total_pay_money: '1666.00',
        total_order_num: 22,
      },
    },
  });

  const statisticTotals = await statisticApi.getIndexTotals({ store_id: 9 }, { storeId: '9' });
  const statisticTotalsRequest = getLastRequest();
  assert(statisticTotalsRequest.url === '/api/merchant/statistics/index-totals?store_id=9', 'Merchant statistic total URL mismatch.');
  assert(statisticTotals.total_com_money === '1288.00', 'Merchant statistic total normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        id: 17,
        cleaningName: '张三',
        userName: 'cleaner_01',
        sex: 1,
        status: 1,
      },
    },
  });

  const cleaningStaffDetail = await collabApi.getCleaningStaffDetail({ id: 17 }, { storeId: '9' });
  const cleaningStaffDetailRequest = getLastRequest();
  assert(cleaningStaffDetailRequest.url === '/api/merchant/collab/staff?id=17', 'Merchant cleaning staff detail URL mismatch.');
  assert(cleaningStaffDetail.cleaningName === '张三', 'Merchant cleaning staff detail normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            id: 31,
            carport_name: 'A01',
            remark: '地面待复查',
          },
        ],
      },
    },
  });

  const cleaningTaskDetail = await cleaningApi.getTaskDetail({ id: 31 }, { storeId: '9' });
  const cleaningTaskDetailRequest = getLastRequest();
  assert(cleaningTaskDetailRequest.url === '/api/merchant/cleaning/tasks/31?id=31', 'Merchant cleaning task detail URL mismatch.');
  assert(cleaningTaskDetail.items[0].carport_name === 'A01', 'Merchant cleaning task detail normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {},
    },
  });

  await cleaningApi.startTask({ carport_id: 31, store_id: 9 }, { storeId: '9' });
  const startCleaningRequest = getLastRequest();
  assert(startCleaningRequest.url === '/api/merchant/cleaning/tasks/31/start', 'Merchant cleaning start URL mismatch.');
  assert(JSON.parse(startCleaningRequest.body || '{}').carport_id === 31, 'Merchant cleaning start payload mismatch.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {},
    },
  });

  await cleaningApi.finishTask({ carport_id: 31, store_id: 9 }, { storeId: '9' });
  const finishCleaningRequest = getLastRequest();
  assert(finishCleaningRequest.url === '/api/merchant/cleaning/tasks/31/finish', 'Merchant cleaning finish URL mismatch.');
  assert(JSON.parse(finishCleaningRequest.body || '{}').carport_id === 31, 'Merchant cleaning finish payload mismatch.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        items: [
          {
            id: 88,
            name: '王五',
            mobile: '13800138002',
            is_black: 0,
            is_visit_prompt: 1,
          },
        ],
        meta: {
          current_page: 1,
          page_size: 15,
          total: 1,
          total_pages: 1,
        },
      },
    },
  });

  const visitorList = await collabApi.listVisitors({ page: 1, page_size: 15, store_id: 9 }, { storeId: '9' });
  const visitorListRequest = getLastRequest();
  assert(visitorListRequest.url === '/api/merchant/collab/visitors?page=1&page_size=15&store_id=9', 'Merchant visitor list URL mismatch.');
  assert(visitorList.items[0].name === '王五', 'Merchant visitor list normalization failed.');
  assert(visitorList.meta.total_pages === 1, 'Merchant visitor list meta normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {
        info: {
          id: 88,
          name: '王五',
          mobile: '13800138002',
          door_name: '正门',
          is_visit_prompt: 1,
        },
        list: [
          {
            id: 801,
            visitor_name: '王五',
            door_name: '正门',
            create_time: '2026-06-13 20:00:00',
          },
        ],
        meta: {
          current_page: 1,
          page_size: 10,
          total: 1,
          total_pages: 1,
        },
      },
    },
  });

  const visitorDetail = await collabApi.getVisitorDetail({ visitor_id: 88, page: 1, page_size: 10 }, { storeId: '9' });
  const visitorDetailRequest = getLastRequest();
  assert(visitorDetailRequest.url === '/api/merchant/collab/visitors/88?visitor_id=88&page=1&page_size=10', 'Merchant visitor detail URL mismatch.');
  assert(visitorDetail.info.name === '王五', 'Merchant visitor detail info normalization failed.');
  assert(visitorDetail.items[0].visitor_name === '王五', 'Merchant visitor detail log normalization failed.');
  assert(visitorDetail.meta.page_size === 10, 'Merchant visitor detail meta normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {},
    },
  });

  await collabApi.updateVisitorRemark({
    visitor_id: 88,
    note: '晚间到店需提醒',
  }, { storeId: '9' });
  const visitorRemarkRequest = getLastRequest();
  assert(visitorRemarkRequest.url === '/api/merchant/collab/visitors/88', 'Merchant visitor remark URL mismatch.');
  assert(JSON.parse(visitorRemarkRequest.body || '{}').visitor_id === 88, 'Merchant visitor remark payload mismatch.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: [
        {
          id: 101,
          store_id: 9,
          store_name: 'Merchant Store',
          carport_name: 'A01',
          type: 1,
          tn_use_time_long: 7200,
          tn_time_long: 3600,
          tn_remind_flag: 1,
          updated_at: '2026-06-14 10:00:00',
        },
      ],
    },
  });

  const reminderList = await collabApi.getReminderStoreList({ storeId: '9' });
  const reminderListRequest = getLastRequest();
  assert(reminderListRequest.url === '/api/merchant/collab/reminders?store_id=9', 'Merchant reminder list URL mismatch.');
  assert(reminderList[0].carport_name === 'A01', 'Merchant reminder list normalization failed.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {},
    },
  });

  await collabApi.updateReminderSetting({
    id: 101,
    carport_id: 101,
    datas: [{ field: 'tn_time_long', value: 7200 }],
  }, { storeId: '9' });
  const reminderUpdateRequest = getLastRequest();
  assert(reminderUpdateRequest.url === '/api/merchant/collab/reminders', 'Merchant reminder update URL mismatch.');
  assert(JSON.parse(reminderUpdateRequest.body || '{}').carport_id === 101, 'Merchant reminder update payload mismatch.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 0,
      message: 'ok',
      data: {},
    },
  });

  await collabApi.updateReminderSetting({
    id: 101,
    datas: [
      { field: 'tn_use_time_long', value: 0 },
      { field: 'tn_remind_flag', value: 0 },
    ],
  }, { storeId: '9' });
  const reminderResetRequest = getLastRequest();
  const reminderResetPayload = JSON.parse(reminderResetRequest.body || '{}');
  assert(reminderResetPayload.datas[0].field === 'tn_use_time_long', 'Merchant reminder reset usage field mismatch.');
  assert(reminderResetPayload.datas[1].field === 'tn_remind_flag', 'Merchant reminder reset flag field mismatch.');

  assert(readMerchantSession().token === 'merchant-token', 'Merchant session persistence failed.');
}

void run();
