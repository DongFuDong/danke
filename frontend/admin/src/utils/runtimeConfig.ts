import { configureAdminApiRuntime, readAdminApiRuntimeConfig } from '@/api/http';

export interface AdminRuntimeConfig {
  appEnv: string;
  appVersion: string;
  apiVersion: string;
  apiBaseUrl: string;
  releaseChannel: string;
  loginRoute: string;
}

function readEnvValue(key: keyof ImportMetaEnv): string {
  const meta = import.meta as ImportMeta & { env?: ImportMetaEnv };
  return typeof meta.env?.[key] === 'string' ? meta.env[key]! : '';
}

const runtimeConfig: AdminRuntimeConfig = {
  appEnv: readEnvValue('VITE_ADMIN_APP_ENV') || 'development',
  appVersion: readEnvValue('VITE_ADMIN_APP_VERSION') || '0.1.0-dev',
  apiVersion: readEnvValue('VITE_ADMIN_API_VERSION') || 'v1',
  apiBaseUrl: readEnvValue('VITE_ADMIN_API_BASE_URL') || '/api/admin',
  releaseChannel: readEnvValue('VITE_ADMIN_APP_ENV') || 'development',
  loginRoute: readEnvValue('VITE_ADMIN_LOGIN_ROUTE') || '/login',
};

export function bootstrapAdminRuntimeConfig(): void {
  configureAdminApiRuntime({
    baseURL: runtimeConfig.apiBaseUrl,
    debug: readEnvValue('VITE_ADMIN_API_DEBUG').toLowerCase() === 'true',
  });
}

export function readAdminRuntimeConfig(): AdminRuntimeConfig {
  return {
    ...runtimeConfig,
    apiBaseUrl: readAdminApiRuntimeConfig().baseURL || runtimeConfig.apiBaseUrl,
  };
}
