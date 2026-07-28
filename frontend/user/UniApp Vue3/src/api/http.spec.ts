import {
  ApiError,
  clearCachedUserProfile,
  clearUserSession,
  configureUserApiRuntime,
  configureUserApiHooks,
  http,
  readCachedUserProfile,
  readUserApiRuntimeConfig,
  readUserSession,
  saveCachedUserProfile,
  saveUserSession,
} from './http';

type MockSuccessResponse = {
  statusCode: number;
  data: unknown;
};

type MockFailureResponse = {
  fail: true;
  error: unknown;
};

type MockResponse = MockSuccessResponse | MockFailureResponse;

function assert(condition: boolean, message: string): void {
  if (!condition) {
    throw new Error(message);
  }
}

const requestQueue: MockResponse[] = [];
const requestCalls: Array<{
  url: string;
  method: string;
  header?: Record<string, string>;
}> = [];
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
      header: options.header,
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
  configureUserApiRuntime({
    baseURL: undefined,
    debug: false,
  });
  configureUserApiHooks({
    onTokenExpired: undefined,
    onRequiresBindMobile: undefined,
    onLoginFailure: undefined,
    onStoreClosed: undefined,
    onRoomUnavailable: undefined,
    onPriceRuleMissing: undefined,
    onNetworkError: undefined,
  });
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
  let requiresBindCount = 0;
  let loginFailureCount = 0;
  let storeClosedCount = 0;
  let roomUnavailableCount = 0;
  let priceRuleMissingCount = 0;
  let networkErrorCount = 0;

  configureUserApiHooks({
    onTokenExpired: () => {
      tokenExpiredCount += 1;
    },
    onRequiresBindMobile: () => {
      requiresBindCount += 1;
    },
    onLoginFailure: () => {
      loginFailureCount += 1;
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
    onNetworkError: () => {
      networkErrorCount += 1;
    },
  });

  configureUserApiRuntime({
    baseURL: 'https://example.test/api/user',
    debug: true,
  });

  assert(readUserApiRuntimeConfig().baseURL === 'https://example.test/api/user', 'Runtime baseURL config failed.');

  saveUserSession({
    token: 'active-token',
    refreshToken: 'refresh-token',
    requires_bind_mobile: false,
  });
  saveCachedUserProfile({
    nickname: 'Tester',
  });

  enqueueResponse({
    statusCode: 401,
    data: {
      code: 10001,
      message: 'token expired',
      trace_id: 'trace-auth-expired',
    },
  });

  const authExpiredError = await expectApiError(
    http.get('/profile'),
    'AUTH_EXPIRED',
    'Auth expired handling',
  );

  assert(authExpiredError.traceId === 'trace-auth-expired', 'Auth expired trace id mismatch.');
  assert(requestCalls[0]?.url === 'https://example.test/api/user/profile', 'Runtime baseURL was not applied.');
  assert(tokenExpiredCount === 1, 'Token expired hook was not triggered.');
  assert(!readUserSession().token, 'Token expired did not clear session.');
  assert(readCachedUserProfile<Record<string, unknown>>() === null, 'Token expired did not clear cached profile.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 10003,
      message: 'bind mobile required',
      data: {
        requires_bind_mobile: true,
      },
    },
  });

  await expectApiError(
    http.post('/profile', {}),
    'REQUIRES_BIND_MOBILE',
    'Requires bind mobile handling',
  );

  assert(requiresBindCount === 1, 'Requires bind mobile hook was not triggered.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 40001,
      message: 'login failed',
      data: {},
    },
  });

  await expectApiError(
    http.post('/auth/wechat-login', {
      code: 'wx-code',
    }),
    'LOGIN_FAILED',
    'Login failure handling',
  );

  assert(loginFailureCount === 1, 'Login failure hook was not triggered.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 42301,
      message: 'store closed',
      data: {
        effective_status: 'PAUSED',
      },
    },
  });

  await expectApiError(
    http.get('/stores/88'),
    'STORE_CLOSED',
    'Store closed handling',
  );

  assert(storeClosedCount === 1, 'Store closed hook was not triggered.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 40901,
      message: 'room unavailable',
      data: {
        room_state: 'LOCKED',
      },
    },
  });

  await expectApiError(
    http.get('/rooms/99'),
    'ROOM_UNAVAILABLE',
    'Room unavailable handling',
  );

  assert(roomUnavailableCount === 1, 'Room unavailable hook was not triggered.');

  enqueueResponse({
    statusCode: 200,
    data: {
      code: 40421,
      message: 'price rule missing',
      data: {
        price_rule_missing: true,
      },
    },
  });

  await expectApiError(
    http.get('/rooms/99/price-preview'),
    'PRICE_RULE_MISSING',
    'Price rule missing handling',
  );

  assert(priceRuleMissingCount === 1, 'Price rule missing hook was not triggered.');

  enqueueResponse({
    fail: true,
    error: new Error('network down'),
  });

  const networkError = await expectApiError(
    http.get('/points'),
    'NETWORK',
    'Network failure handling',
  );

  assert(networkError.message === 'network down', 'Network error message mismatch.');
  assert(networkErrorCount === 1, 'Network error hook was not triggered.');
}

void run();
