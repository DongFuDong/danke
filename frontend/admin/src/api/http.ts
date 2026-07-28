import axios from 'axios';
import type { AxiosError, AxiosRequestConfig, InternalAxiosRequestConfig } from 'axios';

export interface ApiEnvelope<T> {
  code: number;
  message: string;
  data: T;
  trace_id?: string;
}

export type ApiErrorKind = 'AUTH_EXPIRED' | 'FORBIDDEN' | 'NOT_FOUND' | 'SERVER_ERROR' | 'BUSINESS' | 'HTTP' | 'NETWORK';

export interface AdminSessionPayload extends Record<string, unknown> {
  token?: string;
}

export interface AdminApiRuntimeConfig {
  baseURL?: string;
  debug?: boolean;
}

export interface AdminApiRequestDiagnostic {
  url: string;
  method: string;
  status: number | null;
  traceId: string;
  errorKind: ApiErrorKind | 'OK';
  message: string;
  hasToken: boolean;
  timestamp: string;
}

export interface AdminApiHooks {
  onTokenExpired?: (error: ApiError) => void;
  onForbidden?: (error: ApiError) => void;
  onNotFound?: (error: ApiError) => void;
  onServerError?: (error: ApiError) => void;
  onNetworkError?: (error: ApiError) => void;
}

export class ApiError extends Error {
  code?: number;
  traceId?: string;
  status?: number;
  kind: ApiErrorKind;
  payload?: unknown;

  constructor(
    message: string,
    options?: {
      code?: number;
      traceId?: string;
      status?: number;
      kind?: ApiErrorKind;
      payload?: unknown;
    },
  ) {
    super(message);
    this.name = 'ApiError';
    this.code = options?.code;
    this.traceId = options?.traceId;
    this.status = options?.status;
    this.kind = options?.kind || 'BUSINESS';
    this.payload = options?.payload;
  }
}

const ADMIN_SESSION_STORAGE_KEY = 'supereggshell-admin-session';
const ADMIN_API_BASE_URL = '/api/admin';
const MAX_REQUEST_DIAGNOSTICS = 20;

function getEnvRecord(): Partial<ImportMetaEnv> {
  const meta = import.meta as ImportMeta & { env?: ImportMetaEnv };
  return meta.env ?? {};
}

function readEnvValue(key: keyof ImportMetaEnv): string {
  const value = getEnvRecord()[key];
  return typeof value === 'string' ? value : '';
}

let runtimeConfig: AdminApiRuntimeConfig = {
  baseURL: readEnvValue('VITE_ADMIN_API_BASE_URL') || ADMIN_API_BASE_URL,
  debug: readEnvValue('VITE_ADMIN_API_DEBUG').toLowerCase() === 'true',
};

let apiHooks: AdminApiHooks = {};
const requestDiagnostics: AdminApiRequestDiagnostic[] = [];

const httpClient = axios.create({
  baseURL: runtimeConfig.baseURL || ADMIN_API_BASE_URL,
  timeout: 30000,
});

function isRecord(payload: unknown): payload is Record<string, unknown> {
  return typeof payload === 'object' && payload !== null;
}

function isApiEnvelope<T>(payload: unknown): payload is ApiEnvelope<T> {
  return isRecord(payload) && 'code' in payload && 'message' in payload;
}

function debugLog(stage: string, payload: Record<string, unknown>): void {
  if (runtimeConfig.debug) {
    console.info(`[admin-api:${stage}]`, payload);
  }
}

function readSession(): AdminSessionPayload {
  try {
    const raw = localStorage.getItem(ADMIN_SESSION_STORAGE_KEY);
    return raw ? (JSON.parse(raw) as AdminSessionPayload) : {};
  } catch (error) {
    console.warn('Failed to read admin session.', error);
    return {};
  }
}

function getStoredToken(): string {
  const session = readSession();
  return typeof session.token === 'string' ? session.token : '';
}

function extractPayloadMessage(payload: unknown, fallback: string): string {
  if (isApiEnvelope<unknown>(payload)) {
    return payload.message || fallback;
  }

  if (isRecord(payload) && typeof payload.message === 'string' && payload.message.trim() !== '') {
    return payload.message.trim();
  }

  return fallback;
}

function extractPayloadCode(payload: unknown): number | undefined {
  if (!isRecord(payload)) {
    return undefined;
  }

  const code = Number(payload.code);
  return Number.isFinite(code) ? code : undefined;
}

function extractTraceId(payload: unknown): string {
  if (!isRecord(payload)) {
    return '';
  }

  const traceId = payload.trace_id ?? payload.traceId;
  return typeof traceId === 'string' ? traceId : '';
}

function classifyApiErrorKind(payload: unknown, status?: number): ApiErrorKind {
  const code = extractPayloadCode(payload);

  if (status === 401 || code === 401 || code === 100001 || code === 10001 || code === 10002) {
    return 'AUTH_EXPIRED';
  }

  if (status === 403 || code === 140301 || code === 140303) {
    return 'FORBIDDEN';
  }

  if (status === 404 || code === 140404) {
    return 'NOT_FOUND';
  }

  if (status !== undefined && status >= 500) {
    return 'SERVER_ERROR';
  }

  if (status !== undefined && status >= 400) {
    return 'HTTP';
  }

  return 'BUSINESS';
}

function pushRequestDiagnostic(diagnostic: AdminApiRequestDiagnostic): void {
  requestDiagnostics.unshift(diagnostic);

  if (requestDiagnostics.length > MAX_REQUEST_DIAGNOSTICS) {
    requestDiagnostics.length = MAX_REQUEST_DIAGNOSTICS;
  }
}

function createDiagnostic(
  config: AxiosRequestConfig,
  status: number | null,
  traceId: string,
  errorKind: ApiErrorKind | 'OK',
  message: string,
): AdminApiRequestDiagnostic {
  return {
    url: String(config.url || ''),
    method: String(config.method || 'GET').toUpperCase(),
    status,
    traceId,
    errorKind,
    message,
    hasToken: Boolean(getStoredToken()),
    timestamp: new Date().toISOString(),
  };
}

function createApiErrorFromResponse(response: { status: number; data: unknown }, fallback: string): ApiError {
  const message = extractPayloadMessage(response.data, fallback);
  return new ApiError(message, {
    code: extractPayloadCode(response.data),
    traceId: extractTraceId(response.data),
    status: response.status,
    kind: classifyApiErrorKind(response.data, response.status),
    payload: response.data,
  });
}

function handleUnifiedError(error: ApiError): void {
  if (error.kind === 'AUTH_EXPIRED') {
    clearAdminSession();
    apiHooks.onTokenExpired?.(error);
    return;
  }

  if (error.kind === 'FORBIDDEN') {
    apiHooks.onForbidden?.(error);
    return;
  }

  if (error.kind === 'NOT_FOUND') {
    apiHooks.onNotFound?.(error);
    return;
  }

  if (error.kind === 'SERVER_ERROR') {
    apiHooks.onServerError?.(error);
    return;
  }

  if (error.kind === 'NETWORK') {
    apiHooks.onNetworkError?.(error);
  }
}

export function configureAdminApiRuntime(config: Partial<AdminApiRuntimeConfig>): void {
  runtimeConfig = {
    ...runtimeConfig,
    ...config,
  };

  httpClient.defaults.baseURL = runtimeConfig.baseURL || ADMIN_API_BASE_URL;
}

export function readAdminApiRuntimeConfig(): AdminApiRuntimeConfig {
  return { ...runtimeConfig };
}

export function configureAdminApiHooks(hooks: Partial<AdminApiHooks>): void {
  apiHooks = {
    ...apiHooks,
  };

  for (const [key, value] of Object.entries(hooks)) {
    if (value === undefined) {
      delete (apiHooks as Record<string, unknown>)[key];
    } else {
      (apiHooks as Record<string, unknown>)[key] = value;
    }
  }
}

export function readAdminApiDiagnostics(): AdminApiRequestDiagnostic[] {
  return [...requestDiagnostics];
}

export function clearAdminApiDiagnostics(): void {
  requestDiagnostics.length = 0;
}

export function clearAdminSession(): void {
  localStorage.removeItem(ADMIN_SESSION_STORAGE_KEY);
}

export function getApiErrorMessage(error: unknown, fallback = '请求失败，请稍后重试。'): string {
  if (error instanceof ApiError) {
    return error.message || fallback;
  }

  if (error instanceof Error) {
    return error.message || fallback;
  }

  return fallback;
}

httpClient.interceptors.request.use((config: InternalAxiosRequestConfig) => {
  const token = getStoredToken();

  config.baseURL = runtimeConfig.baseURL || ADMIN_API_BASE_URL;
  config.headers.Accept = 'application/json';
  config.headers['X-Requested-With'] = 'XMLHttpRequest';

  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }

  debugLog('request', {
    url: config.url || '',
    method: config.method || 'get',
    baseURL: config.baseURL,
    hasToken: Boolean(token),
  });

  return config;
});

async function request<T>(config: AxiosRequestConfig): Promise<T> {
  try {
    const response = await httpClient.request<ApiEnvelope<T> | T>(config);
    const payload = response.data;

    debugLog('response', {
      url: config.url || '',
      method: config.method || 'get',
      status: response.status,
      traceId: extractTraceId(payload),
    });

    if (response.status >= 400) {
      const error = createApiErrorFromResponse(response, `请求失败，服务返回 ${response.status}`);
      pushRequestDiagnostic(createDiagnostic(config, response.status, error.traceId || '', error.kind, error.message));
      handleUnifiedError(error);
      throw error;
    }

    if (isApiEnvelope<T>(payload)) {
      if (payload.code !== 0) {
        const error = createApiErrorFromResponse(
          {
            status: response.status,
            data: payload,
          },
          '业务请求失败。',
        );
        pushRequestDiagnostic(createDiagnostic(config, response.status, error.traceId || '', error.kind, error.message));
        handleUnifiedError(error);
        throw error;
      }

      pushRequestDiagnostic(createDiagnostic(config, response.status, payload.trace_id || '', 'OK', payload.message || 'ok'));
      return payload.data;
    }

    pushRequestDiagnostic(createDiagnostic(config, response.status, '', 'OK', 'ok'));
    return payload as T;
  } catch (error) {
    if (axios.isAxiosError(error)) {
      const axiosError = error as AxiosError<unknown>;

      if (axiosError.response) {
        const apiError = createApiErrorFromResponse(axiosError.response, `请求失败，服务返回 ${axiosError.response.status}`);
        pushRequestDiagnostic(
          createDiagnostic(config, axiosError.response.status, apiError.traceId || '', apiError.kind, apiError.message),
        );
        handleUnifiedError(apiError);
        throw apiError;
      }

      const apiError = new ApiError(axiosError.message || '网络请求失败，请检查连接后重试。', {
        kind: 'NETWORK',
        payload: error,
      });
      pushRequestDiagnostic(createDiagnostic(config, null, '', 'NETWORK', apiError.message));
      handleUnifiedError(apiError);
      throw apiError;
    }

    throw error;
  }
}

export const http = {
  request,
  get<T>(url: string, config?: AxiosRequestConfig) {
    return request<T>({
      ...config,
      method: 'GET',
      url,
    });
  },
  post<T>(url: string, data?: unknown, config?: AxiosRequestConfig) {
    return request<T>({
      ...config,
      method: 'POST',
      url,
      data,
    });
  },
  put<T>(url: string, data?: unknown, config?: AxiosRequestConfig) {
    return request<T>({
      ...config,
      method: 'PUT',
      url,
      data,
    });
  },
  patch<T>(url: string, data?: unknown, config?: AxiosRequestConfig) {
    return request<T>({
      ...config,
      method: 'PATCH',
      url,
      data,
    });
  },
  delete<T>(url: string, config?: AxiosRequestConfig) {
    return request<T>({
      ...config,
      method: 'DELETE',
      url,
    });
  },
};

export { httpClient };
