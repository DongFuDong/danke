const DEFAULT_TIMEOUT_MS = 10000;

const probes = [
  {
    name: 'admin-health',
    method: 'GET',
    baseUrlEnv: 'ADMIN_BASE_URL',
    path: '/health',
  },
  {
    name: 'merchant-health',
    method: 'GET',
    baseUrlEnv: 'MERCHANT_BASE_URL',
    path: '/health',
  },
  {
    name: 'user-health',
    method: 'GET',
    baseUrlEnv: 'USER_BASE_URL',
    path: '/health',
  },
  {
    name: 'admin-login',
    method: 'POST',
    baseUrlEnv: 'ADMIN_BASE_URL',
    path: '/auth/login',
    headers: {
      'Content-Type': 'application/json',
    },
    body: {
      username: 'admin',
      password: 'admin123456',
    },
  },
  {
    name: 'merchant-login',
    method: 'POST',
    baseUrlEnv: 'MERCHANT_BASE_URL',
    path: '/auth/login',
    headers: {
      'Content-Type': 'application/json',
    },
    body: {
      account: 'legacy_demo',
      password: '123456',
    },
  },
  {
    name: 'user-wechat-login',
    method: 'POST',
    baseUrlEnv: 'USER_BASE_URL',
    path: '/auth/wechat-login',
    headers: {
      'Content-Type': 'application/json',
    },
    body: {
      code: 'demo-code',
    },
  },
  {
    name: 'user-bind-mobile-branch',
    method: 'POST',
    baseUrlEnv: 'USER_BASE_URL',
    path: '/auth/wechat-login',
    headers: {
      'Content-Type': 'application/json',
    },
    body: {
      code: 'bind-mobile',
    },
  },
  {
    name: 'admin-401',
    method: 'GET',
    baseUrlEnv: 'ADMIN_BASE_URL',
    path: '/me',
  },
  {
    name: 'merchant-401',
    method: 'GET',
    baseUrlEnv: 'MERCHANT_BASE_URL',
    path: '/me/context',
  },
  {
    name: 'user-401',
    method: 'GET',
    baseUrlEnv: 'USER_BASE_URL',
    path: '/me',
  },
  {
    name: 'admin-403',
    method: 'GET',
    baseUrlEnv: 'ADMIN_BASE_URL',
    path: '/me/forbidden',
    headers: {
      Authorization: 'Bearer admin-token',
    },
  },
  {
    name: 'merchant-403',
    method: 'GET',
    baseUrlEnv: 'MERCHANT_BASE_URL',
    path: '/me/forbidden',
    headers: {
      Authorization: 'Bearer merchant-token',
    },
  },
  {
    name: 'user-403',
    method: 'GET',
    baseUrlEnv: 'USER_BASE_URL',
    path: '/me/forbidden',
    headers: {
      Authorization: 'Bearer user-token',
    },
  },
  {
    name: 'merchant-500',
    method: 'GET',
    baseUrlEnv: 'MERCHANT_BASE_URL',
    path: '/debug/boom',
  },
  {
    name: 'admin-list',
    method: 'GET',
    baseUrlEnv: 'ADMIN_BASE_URL',
    path: '/stores',
  },
  {
    name: 'admin-detail',
    method: 'GET',
    baseUrlEnv: 'ADMIN_BASE_URL',
    path: '/stores/91',
  },
  {
    name: 'merchant-list',
    method: 'GET',
    baseUrlEnv: 'MERCHANT_BASE_URL',
    path: '/stores',
    headers: {
      Authorization: 'Bearer merchant-token',
      'X-Store-Id': '91',
    },
  },
  {
    name: 'merchant-detail',
    method: 'GET',
    baseUrlEnv: 'MERCHANT_BASE_URL',
    path: '/stores/91',
    headers: {
      Authorization: 'Bearer merchant-token',
      'X-Store-Id': '91',
    },
  },
  {
    name: 'user-list',
    method: 'GET',
    baseUrlEnv: 'USER_BASE_URL',
    path: '/stores',
  },
  {
    name: 'user-detail',
    method: 'GET',
    baseUrlEnv: 'USER_BASE_URL',
    path: '/stores/91',
  },
];

function normalizeBaseUrl(value) {
  if (!value || typeof value !== 'string') {
    return '';
  }

  return value.endsWith('/') ? value.slice(0, -1) : value;
}

function extractTraceId(payloadText) {
  const match = /"trace_id"\s*:\s*"([^"]+)"/.exec(payloadText);
  return match ? match[1] : '';
}

async function probeOne(probe, timeoutMs) {
  const baseUrl = normalizeBaseUrl(process.env[probe.baseUrlEnv]);

  if (!baseUrl) {
    return {
      name: probe.name,
      url: '',
      status: 'skipped',
      detail: `missing env ${probe.baseUrlEnv}`,
      traceId: '',
      bodyPreview: '',
    };
  }

  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);
  const url = `${baseUrl}${probe.path}`;

  try {
    const response = await fetch(url, {
      method: probe.method,
      headers: probe.headers,
      body: probe.body ? JSON.stringify(probe.body) : undefined,
      signal: controller.signal,
    });
    const text = await response.text();

    return {
      name: probe.name,
      url,
      status: response.status,
      detail: response.statusText,
      traceId: extractTraceId(text),
      bodyPreview: text.slice(0, 220),
    };
  } catch (error) {
    return {
      name: probe.name,
      url,
      status: 'network_error',
      detail: error instanceof Error ? error.message : String(error),
      traceId: '',
      bodyPreview: '',
    };
  } finally {
    clearTimeout(timer);
  }
}

async function main() {
  const timeoutMs = Number(process.env.PROBE_TIMEOUT_MS || DEFAULT_TIMEOUT_MS);
  const results = [];

  for (const probe of probes) {
    results.push(await probeOne(probe, timeoutMs));
  }

  process.stdout.write(`${JSON.stringify({ timeoutMs, results }, null, 2)}\n`);
}

await main();
