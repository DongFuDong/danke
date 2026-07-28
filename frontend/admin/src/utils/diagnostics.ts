import { readAdminApiDiagnostics } from '@/api/http';
import { useAuthStore } from '@/stores/auth';
import { pinia } from '@/stores';
import { readAdminRuntimeConfig } from './runtimeConfig';

export interface AdminDiagnosticsSnapshot {
  env: string;
  appVersion: string;
  apiVersion: string;
  apiBaseUrl: string;
  loginRoute: string;
  userId: string;
  username: string;
  latestRequestTraceId: string;
  latestRequestUrl: string;
  latestRequestStatus: string;
  latestRequestKind: string;
  latestRequestTime: string;
}

export function buildAdminDiagnosticsSnapshot(): AdminDiagnosticsSnapshot {
  const config = readAdminRuntimeConfig();
  const authStore = useAuthStore(pinia);
  const latestRequest = readAdminApiDiagnostics()[0];

  return {
    env: config.appEnv,
    appVersion: config.appVersion,
    apiVersion: config.apiVersion,
    apiBaseUrl: config.apiBaseUrl,
    loginRoute: config.loginRoute,
    userId: authStore.user?.id ? String(authStore.user.id) : '',
    username: authStore.user?.username || '',
    latestRequestTraceId: latestRequest?.traceId || '',
    latestRequestUrl: latestRequest?.url || '',
    latestRequestStatus: latestRequest?.status === null || latestRequest?.status === undefined ? '' : String(latestRequest.status),
    latestRequestKind: latestRequest?.errorKind || '',
    latestRequestTime: latestRequest?.timestamp || '',
  };
}
