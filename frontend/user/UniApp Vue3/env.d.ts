/// <reference types="@dcloudio/types" />

declare module '*.vue' {
  import type { DefineComponent } from 'vue';

  const component: DefineComponent<Record<string, never>, Record<string, never>, unknown>;
  export default component;
}

interface ImportMetaEnv {
  readonly VITE_USER_API_BASE_URL?: string;
  readonly VITE_USER_API_PROXY_TARGET?: string;
  readonly VITE_USER_API_DEBUG?: string;
  readonly VITE_USER_APP_ENV?: string;
  readonly VITE_USER_APP_VERSION?: string;
  readonly VITE_USER_API_VERSION?: string;
  readonly VITE_USER_ANALYTICS_ENABLED?: string;
  readonly VITE_USER_GRAY_ENABLED?: string;
  readonly VITE_USER_GRAY_ALLOW_GUEST?: string;
  readonly VITE_USER_GRAY_FALLBACK_URL?: string;
  readonly VITE_USER_RELEASE_CHANNEL?: string;
  readonly VITE_LOGIN_ROUTE?: string;
  readonly VITE_BIND_MOBILE_ROUTE?: string;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}

declare const __USER_API_BASE_URL__: string;
declare const __USER_API_DEBUG__: boolean;
declare const __USER_APP_ENV__: string;
declare const __USER_APP_VERSION__: string;
declare const __USER_API_VERSION__: string;
declare const __USER_ANALYTICS_ENABLED__: boolean;
declare const __USER_GRAY_ENABLED__: boolean;
declare const __USER_GRAY_ALLOW_GUEST__: boolean;
declare const __USER_GRAY_FALLBACK_URL__: string;
declare const __USER_RELEASE_CHANNEL__: string;
declare const __USER_LOGIN_ROUTE__: string;
declare const __USER_BIND_MOBILE_ROUTE__: string;
