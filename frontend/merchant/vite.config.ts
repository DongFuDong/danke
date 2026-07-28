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
  const proxyTarget = (env.VITE_MERCHANT_API_PROXY_TARGET || 'http://127.0.0.1:8080').replace(/\/$/, '');
  const merchantApiBaseUrl = isH5 ? (env.VITE_MERCHANT_API_BASE_URL || '/api/merchant') : `${proxyTarget}/api/merchant`;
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
  const merchantDefines = {
    __MERCHANT_API_BASE_URL__: JSON.stringify(merchantApiBaseUrl),
    __MERCHANT_API_DEBUG__: JSON.stringify(String(env.VITE_MERCHANT_API_DEBUG || '').toLowerCase() === 'true'),
    __MERCHANT_APP_ENV__: JSON.stringify(env.VITE_MERCHANT_APP_ENV || mode || 'development'),
    __MERCHANT_AUTH_MOCK_ENABLED__: JSON.stringify(String(env.VITE_MERCHANT_AUTH_MOCK_ENABLED || '').toLowerCase() === 'true'),
  };

  return {
    plugins: [uni()],
    define: {
      ...h5Defines,
      ...merchantDefines,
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
      port: 5175,
      proxy: {
        '/api': {
          target: proxyTarget,
          changeOrigin: true,
        },
      },
    },
  };
});
