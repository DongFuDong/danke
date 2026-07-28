/// <reference types="vite/client" />
/// <reference types="@dcloudio/types" />

declare module '*.vue' {
  import type { DefineComponent } from 'vue';

  const component: DefineComponent<Record<string, unknown>, Record<string, unknown>, unknown>;
  export default component;
}

interface ImportMetaEnv {
  readonly VITE_MERCHANT_API_BASE_URL?: string;
  readonly VITE_MERCHANT_API_DEBUG?: string;
  readonly VITE_MERCHANT_APP_ENV?: string;
  readonly VITE_MERCHANT_APP_VERSION?: string;
  readonly VITE_MERCHANT_API_VERSION?: string;
  readonly VITE_MERCHANT_API_PROXY_TARGET?: string;
  readonly VITE_MERCHANT_AUTH_MOCK_ENABLED?: string;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}

declare const __MERCHANT_API_BASE_URL__: string;
declare const __MERCHANT_API_DEBUG__: boolean;
declare const __MERCHANT_APP_ENV__: string;
declare const __MERCHANT_AUTH_MOCK_ENABLED__: boolean;
