import { readFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const scriptDir = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(scriptDir, '..', '..');
const apps = [
  {
    app: 'user',
    dir: path.join(rootDir, 'user', 'UniApp Vue3'),
    required: [
      'VITE_USER_API_BASE_URL',
      'VITE_USER_API_DEBUG',
      'VITE_USER_APP_ENV',
      'VITE_USER_APP_VERSION',
      'VITE_USER_API_VERSION',
      'VITE_USER_ANALYTICS_ENABLED',
      'VITE_USER_GRAY_ENABLED',
      'VITE_USER_GRAY_ALLOW_GUEST',
      'VITE_USER_GRAY_FALLBACK_URL',
      'VITE_USER_RELEASE_CHANNEL',
      'VITE_LOGIN_ROUTE',
      'VITE_BIND_MOBILE_ROUTE',
    ],
    placeholder: /example\.com|localhost|127\.0\.0\.1|\/api\/user/i,
  },
  {
    app: 'merchant',
    dir: path.join(rootDir, 'merchant'),
    required: [
      'VITE_MERCHANT_API_BASE_URL',
      'VITE_MERCHANT_API_DEBUG',
      'VITE_MERCHANT_APP_ENV',
      'VITE_MERCHANT_APP_VERSION',
      'VITE_MERCHANT_API_VERSION',
      'VITE_MERCHANT_API_PROXY_TARGET',
      'VITE_MERCHANT_AUTH_MOCK_ENABLED',
    ],
    placeholder: /example\.com|localhost|127\.0\.0\.1|\/api\/merchant/i,
  },
  {
    app: 'admin',
    dir: path.join(rootDir, 'admin'),
    required: [
      'VITE_ADMIN_API_BASE_URL',
      'VITE_ADMIN_API_DEBUG',
      'VITE_ADMIN_APP_ENV',
      'VITE_ADMIN_APP_VERSION',
      'VITE_ADMIN_API_VERSION',
      'VITE_ADMIN_API_PROXY_TARGET',
      'VITE_ADMIN_AUTH_MODE',
      'VITE_ADMIN_LOGIN_ROUTE',
    ],
    placeholder: /example\.com|localhost|127\.0\.0\.1|\/api\/admin/i,
  },
];

function parseEnv(text) {
  const map = new Map();
  for (const rawLine of text.split(/\r?\n/)) {
    const line = rawLine.trim();
    if (!line || line.startsWith('#')) {
      continue;
    }
    const index = line.indexOf('=');
    if (index < 0) {
      continue;
    }
    const key = line.slice(0, index).trim();
    const value = line.slice(index + 1).trim();
    map.set(key, value);
  }
  return map;
}

function findEnvFile(dir) {
  const candidates = ['.env.development', '.env.test', '.env.staging', '.env.production'];
  return candidates.map((name) => path.join(dir, name));
}

async function auditApp(app) {
  const files = await Promise.all(
    findEnvFile(app.dir).map(async (file) => {
      try {
        return { file, text: await readFile(file, 'utf8') };
      } catch {
        return { file, text: null };
      }
    }),
  );

  return files.map(({ file, text }) => {
    if (text === null) {
      return {
        app: app.app,
        file,
        status: 'missing',
        missingKeys: app.required,
        placeholderKeys: [],
      };
    }

    const env = parseEnv(text);
    const missingKeys = app.required.filter((key) => !env.has(key));
    const placeholderKeys = app.required.filter((key) => app.placeholder.test(String(env.get(key) || '')));

    return {
      app: app.app,
      file,
      status: missingKeys.length > 0 ? 'missing_keys' : placeholderKeys.length > 0 ? 'placeholder' : 'ok',
      missingKeys,
      placeholderKeys,
    };
  });
}

const results = [];
for (const app of apps) {
  results.push(...(await auditApp(app)));
}

process.stdout.write(`${JSON.stringify(results, null, 2)}\n`);
