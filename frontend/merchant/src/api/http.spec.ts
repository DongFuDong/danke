import {
  ApiError,
  clearMerchantSession,
  configureMerchantApiHooks,
  http,
  readMerchantSession,
  saveMerchantSession,
} from './http';

type MockSuccessResponse = {
  ok: boolean;
  status: number;
  statusText: string;
  payload: unknown;
};

interface FetchCall {
  url: string;
  method: string;
  headers: Record<string, string>;
}

function assert(condition: boolean, message: string): void {
  if (!condition) {
    throw new Error(message);
  }
}

const requestQueue: MockSuccessResponse[] = [];
const storage = new Map<string, string>();
const fetchCalls: FetchCall[] = [];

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
    headers: (init?.headers || {}) as Record<string, string>,
  });

  const next = requestQueue.shift();

  if (!next) {
    throw new Error('No mocked merchant response prepared.');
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
  configureMerchantApiHooks({
    onTokenExpired: undefined,
    onStoreClosed: undefined,
    onRoomUnavailable: undefined,
    onPriceRuleMissing: undefined,
  });
}

function getLastRequest(): FetchCall {
  const request = fetchCalls[fetchCalls.length - 1];

  if (!request) {
    throw new Error('No merchant request was recorded.');
  }

  return request;
}

async function expectApiError(task: Promise<unknown>, expectedKind: string, message: string): Promise<ApiError> {
  try {
    await task;
  } catch (error) {
    assert(error instanceof ApiError, `${message}: error instance mismatch.`);
    assert(error.kind === expectedKind, `${message}: error kind mismatch.`);
    return error;
  }

  throw new Error(`${message}: expected promise to reject.`);
}

async function run(): Promise<void> {
  resetState();

  let tokenExpiredCount = 0;
  let storeClosedCount = 0;
  let roomUnavailableCount = 0;
  let priceRuleMissingCount = 0;

  configureMerchantApiHooks({
    onTokenExpired: () => {
      tokenExpiredCount += 1;
    },
    onStoreClosed: () => {
      storeClosedCount += 1;
    },
    onRoomUnavailable: () => {
      roomUnavailableCount += 1;
    },
    onPriceRuleMissing: () => {
      priceRuleMissingCount += 1;
    },
  });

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
        store_name: '人民广场店',
      },
    },
  });

  await http.get('/finance/wallet-summary');

  const walletRequest = getLastRequest();
  assert(walletRequest.headers['X-Store-Id'] === '9', 'Merchant wallet request did not include current store header.');

  enqueueResponse({
    ok: false,
    status: 401,
    statusText: 'Unauthorized',
    payload: {
      code: 10001,
      message: 'token expired',
      trace_id: 'merchant-trace-auth',
    },
  });

  const authExpiredError = await expectApiError(
    http.get('/stores/9'),
    'AUTH_EXPIRED',
    'Merchant auth expired handling',
  );

  assert(authExpiredError.traceId === 'merchant-trace-auth', 'Merchant auth expired trace id mismatch.');
  assert(tokenExpiredCount === 1, 'Merchant token expired hook was not triggered.');
  assert(!readMerchantSession().token, 'Merchant token expired did not clear session.');

  saveMerchantSession({
    token: 'merchant-token',
    current_store_id: 9,
  });

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 42301,
      message: 'store closed',
      data: {
        effective_status: 'PAUSED',
      },
    },
  });

  await expectApiError(
    http.get('/stores/9'),
    'STORE_CLOSED',
    'Merchant store closed handling',
  );

  assert(storeClosedCount === 1, 'Merchant store closed hook was not triggered.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 40901,
      message: 'room unavailable',
      data: {
        room_state: 'LOCKED',
      },
    },
  });

  await expectApiError(
    http.get('/rooms/12'),
    'ROOM_UNAVAILABLE',
    'Merchant room unavailable handling',
  );

  assert(roomUnavailableCount === 1, 'Merchant room unavailable hook was not triggered.');

  enqueueResponse({
    ok: true,
    status: 200,
    statusText: 'OK',
    payload: {
      code: 40421,
      message: 'price rule missing',
      data: {
        price_rule_missing: true,
      },
    },
  });

  await expectApiError(
    http.get('/room-categories/5/segment-price-rules'),
    'PRICE_RULE_MISSING',
    'Merchant price rule missing handling',
  );

  assert(priceRuleMissingCount === 1, 'Merchant price rule missing hook was not triggered.');
}

void run();
