function assert(condition: boolean, message: string): void {
  if (!condition) {
    throw new Error(message);
  }
}
import {
  ApiError,
  clearAdminApiDiagnostics,
  clearAdminSession,
  configureAdminApiHooks,
  configureAdminApiRuntime,
  http,
  readAdminApiDiagnostics,
  readAdminApiRuntimeConfig,
} from './http';

type MockResponse = {
  status: number;
  data: unknown;
};

const queue: MockResponse[] = [];

function installFetchMock(): void {
  // axios uses XMLHttpRequest in browser-like env; Node adapter is fine with mocked adapter below
}

function resetState(): void {
  queue.length = 0;
  localStorage.clear();
  clearAdminSession();
  clearAdminApiDiagnostics();
  configureAdminApiRuntime({
    baseURL: '/api/admin',
    debug: false,
  });
  configureAdminApiHooks({
    onTokenExpired: undefined,
    onForbidden: undefined,
    onNotFound: undefined,
    onServerError: undefined,
  });
}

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

async function expectApiError(task: Promise<unknown>, expectedKind: string): Promise<ApiError> {
  try {
    await task;
  } catch (error) {
    const apiError = error as ApiError;
    assert(apiError instanceof ApiError, 'Expected ApiError instance.');
    assert(apiError.kind === expectedKind, `Expected error kind ${expectedKind}, got ${apiError.kind}.`);
    return apiError;
  }

  throw new Error('Expected promise to reject.');
}

async function run(): Promise<void> {
  installFetchMock();
  resetState();

  const { httpClient } = await import('./http');
  httpClient.defaults.adapter = async (config) => {
    const next = queue.shift();

    if (!next) {
      throw new Error(`No mocked response for ${config.method} ${config.url}`);
    }

    return {
      data: next.data,
      status: next.status,
      statusText: String(next.status),
      headers: {},
      config,
    };
  };

  configureAdminApiRuntime({
    baseURL: 'https://example.test/api/admin',
    debug: true,
  });

  assert(readAdminApiRuntimeConfig().baseURL === 'https://example.test/api/admin', 'Admin runtime baseURL mismatch.');

  localStorage.setItem(
    'supereggshell-admin-session',
    JSON.stringify({
      token: 'admin-token',
    }),
  );

  let tokenExpiredCount = 0;
  let forbiddenCount = 0;
  let notFoundCount = 0;
  let serverErrorCount = 0;

  configureAdminApiHooks({
    onTokenExpired: () => {
      tokenExpiredCount += 1;
    },
    onForbidden: () => {
      forbiddenCount += 1;
    },
    onNotFound: () => {
      notFoundCount += 1;
    },
    onServerError: () => {
      serverErrorCount += 1;
    },
  });

  queue.push({
    status: 200,
    data: {
      code: 0,
      message: 'ok',
      trace_id: 'trace-list',
      data: {
        items: [],
        meta: {
          total: 0,
        },
      },
    },
  });

  const listPayload = await http.get<{ items: unknown[]; meta: { total: number } }>('/stores');
  assert(listPayload.meta.total === 0, 'Admin list payload meta.total mismatch.');
  assert(readAdminApiDiagnostics()[0]?.traceId === 'trace-list', 'Admin trace diagnostic mismatch.');

  queue.push({
    status: 401,
    data: {
      code: 10001,
      message: 'token expired',
      trace_id: 'trace-auth',
    },
  });

  const authError = await expectApiError(http.get('/stores/1'), 'AUTH_EXPIRED');
  assert(authError.traceId === 'trace-auth', 'Admin auth trace id mismatch.');
  assert(tokenExpiredCount === 1, 'Admin token expired hook was not triggered.');
  assert(localStorage.getItem('supereggshell-admin-session') === null, 'Admin session was not cleared on auth expiry.');

  localStorage.setItem(
    'supereggshell-admin-session',
    JSON.stringify({
      token: 'admin-token',
    }),
  );

  queue.push({
    status: 403,
    data: {
      message: 'forbidden',
      trace_id: 'trace-403',
    },
  });

  await expectApiError(http.get('/orders'), 'FORBIDDEN');
  assert(forbiddenCount === 1, 'Admin forbidden hook was not triggered.');

  queue.push({
    status: 404,
    data: {
      message: 'not found',
      trace_id: 'trace-404',
    },
  });

  await expectApiError(http.get('/orders/404'), 'NOT_FOUND');
  assert(notFoundCount === 1, 'Admin not found hook was not triggered.');

  queue.push({
    status: 500,
    data: {
      message: 'server error',
      trace_id: 'trace-500',
    },
  });

  await expectApiError(http.get('/orders/500'), 'SERVER_ERROR');
  assert(serverErrorCount === 1, 'Admin server error hook was not triggered.');
}

void run();
