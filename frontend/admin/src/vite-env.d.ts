/// <reference types="vite/client" />

interface ImportMetaEnv {
  readonly VITE_APP_TITLE?: string;
  readonly VITE_ADMIN_API_BASE_URL?: string;
  readonly VITE_ADMIN_API_DEBUG?: string;
  readonly VITE_ADMIN_APP_ENV?: string;
  readonly VITE_ADMIN_APP_VERSION?: string;
  readonly VITE_ADMIN_API_VERSION?: string;
  readonly VITE_ADMIN_API_PROXY_TARGET?: string;
  readonly VITE_ADMIN_AUTH_MODE?: 'mock' | 'api';
  readonly VITE_ADMIN_LOGIN_ROUTE?: string;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}
