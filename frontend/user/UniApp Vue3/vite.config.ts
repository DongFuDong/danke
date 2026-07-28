import { defineConfig, loadEnv } from 'vite';
import uniPluginModule from '@dcloudio/vite-plugin-uni';
import { fileURLToPath, URL } from 'node:url';
import { initFeatures } from '@dcloudio/uni-cli-shared/dist/vite/features.js';
import { parsePagesJsonOnce } from '@dcloudio/uni-cli-shared/dist/json/pages.js';
import { parseManifestJsonOnce } from '@dcloudio/uni-cli-shared/dist/json/manifest.js';

const uni =
  typeof uniPluginModule === 'function'
    ? uniPluginModule
    : (uniPluginModule as { default?: typeof uniPluginModule }).default!;

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '');
  const isH5 = process.env.UNI_PLATFORM === 'h5';
  const proxyTarget = (env.VITE_USER_API_PROXY_TARGET || 'http://127.0.0.1:8080').replace(/\/$/, '');
  const userApiBaseUrl = isH5 ? (env.VITE_USER_API_BASE_URL || '/api/user') : `${proxyTarget}/api/user`;
  const inputDir = process.env.UNI_INPUT_DIR || fileURLToPath(new URL('./src', import.meta.url));
  const h5Defines = isH5
    ? initFeatures({
        inputDir,
        command: 'serve',
        platform: 'h5',
        pagesJson: parsePagesJsonOnce(inputDir, 'h5'),
        manifestJson: parseManifestJsonOnce(inputDir),
        ssr: false,
      })
    : {};
  const userDefines = {
    __USER_API_BASE_URL__: JSON.stringify(userApiBaseUrl),
    __USER_API_DEBUG__: JSON.stringify(String(env.VITE_USER_API_DEBUG || '').toLowerCase() === 'true'),
    __USER_APP_ENV__: JSON.stringify(env.VITE_USER_APP_ENV || mode || 'development'),
    __USER_APP_VERSION__: JSON.stringify(env.VITE_USER_APP_VERSION || '0.1.0-dev'),
    __USER_API_VERSION__: JSON.stringify(env.VITE_USER_API_VERSION || 'v1'),
    __USER_ANALYTICS_ENABLED__: JSON.stringify(String(env.VITE_USER_ANALYTICS_ENABLED || '').toLowerCase() === 'true'),
    __USER_GRAY_ENABLED__: JSON.stringify(String(env.VITE_USER_GRAY_ENABLED || '').toLowerCase() === 'true'),
    __USER_GRAY_ALLOW_GUEST__: JSON.stringify(String(env.VITE_USER_GRAY_ALLOW_GUEST || '').toLowerCase() === 'true'),
    __USER_GRAY_FALLBACK_URL__: JSON.stringify(env.VITE_USER_GRAY_FALLBACK_URL || ''),
    __USER_RELEASE_CHANNEL__: JSON.stringify(env.VITE_USER_RELEASE_CHANNEL || 'local'),
    __USER_LOGIN_ROUTE__: JSON.stringify(env.VITE_LOGIN_ROUTE || ''),
    __USER_BIND_MOBILE_ROUTE__: JSON.stringify(env.VITE_BIND_MOBILE_ROUTE || ''),
  };

  return {
    plugins: [uni()],
    define: {
      ...h5Defines,
      ...userDefines,
    },
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
        ...(isH5
          ? {
              vue: '@dcloudio/uni-h5-vue',
              'vue/package.json': '@dcloudio/uni-h5-vue/package.json',
            }
          : {}),
      },
    },
    optimizeDeps: {
      exclude: isH5 ? ['vue', '@dcloudio/uni-app'] : [],
    },
    server: {
      host: '127.0.0.1',
      port: 5173,
      proxy: {
        '/api': {
          target: proxyTarget,
          changeOrigin: true,
        },
      },
    },
  };
});
