export interface ApiEnvelope<T> {
  code: number;
  message: string;
  data: T;
  trace_id?: string;
}

export type ApiErrorKind =
  | 'AUTH_EXPIRED'
  | 'REQUIRES_BIND_MOBILE'
  | 'LOGIN_FAILED'
  | 'STORE_CLOSED'
  | 'ROOM_UNAVAILABLE'
  | 'PRICE_RULE_MISSING'
  | 'BUSINESS'
  | 'HTTP'
  | 'NETWORK';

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

export type QueryValue = string | number | boolean | null | undefined;
export type QueryParams = Record<string, QueryValue | QueryValue[]>;
export type HttpMethod = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';

export interface UserSessionPayload extends Record<string, unknown> {
  token?: string;
  refresh_token?: string;
  refreshToken?: string;
  session_id?: string | number | null;
  sessionId?: string | number | null;
  user_id?: string | number | null;
  userId?: string | number | null;
  mobile?: string | null;
  requires_bind_mobile?: boolean;
  requiresBindMobile?: boolean;
  merged?: boolean;
}

export interface UserApiHooks {
  onTokenExpired?: (error: ApiError) => void;
  onRequiresBindMobile?: (error: ApiError) => void;
  onLoginFailure?: (error: ApiError) => void;
  onStoreClosed?: (error: ApiError) => void;
  onRoomUnavailable?: (error: ApiError) => void;
  onPriceRuleMissing?: (error: ApiError) => void;
  onNetworkError?: (error: ApiError) => void;
}

export interface UserApiRuntimeConfig {
  baseURL?: string;
  debug?: boolean;
}

export interface UserApiRequestDiagnostic {
  url: string;
  method: HttpMethod;
  status: number | null;
  traceId: string;
  errorKind: ApiErrorKind | 'OK';
  message: string;
  hasToken: boolean;
  timestamp: string;
}

export interface RequestOptions {
  headers?: Record<string, string>;
  query?: QueryParams;
  idempotencyKey?: string;
  baseURL?: string;
  skipAuthFailureHandling?: boolean;
}

export interface RequestConfig extends RequestOptions {
  url: string;
  method?: HttpMethod;
  data?: unknown;
}

interface UniRuntime {
  request?: (options: {
    url: string;
    method: HttpMethod;
    data?: unknown;
    header?: Record<string, string>;
    success?: (response: { statusCode: number; data: unknown }) => void;
    fail?: (error: unknown) => void;
  }) => void;
  getStorageSync?: (key: string) => unknown;
  setStorageSync?: (key: string, value: unknown) => void;
  removeStorageSync?: (key: string) => void;
}

interface HttpResponsePayload {
  statusCode: number;
  data: unknown;
}

const USER_SESSION_STORAGE_KEY = 'supereggshell-user-session';
const USER_PROFILE_STORAGE_KEY = 'supereggshell-user-profile';
const USER_API_BASE_URL = '/api/user';
const AUTH_EXPIRED_CODES = new Set([401, 403, 10001, 10002]);
const REQUIRES_BIND_CODES = new Set([428, 505, 10003]);
const STORE_CLOSED_CODES = new Set([42301, 42302, 46001]);
const ROOM_UNAVAILABLE_CODES = new Set([40901, 40902, 46002]);
const PRICE_RULE_MISSING_CODES = new Set([40421, 46003]);

let userApiHooks: UserApiHooks = {};
let userApiRuntimeConfig: UserApiRuntimeConfig = {};
const requestDiagnostics: UserApiRequestDiagnostic[] = [];
const MAX_REQUEST_DIAGNOSTICS = 20;

function getUniRuntime(): UniRuntime | undefined {
  const runtime = globalThis as { uni?: UniRuntime; wx?: UniRuntime };

  if (runtime.uni) {
    return runtime.uni;
  }

  if (runtime.wx) {
    return runtime.wx;
  }

  return undefined;
}

function isRecord(payload: unknown): payload is Record<string, unknown> {
  return typeof payload === 'object' && payload !== null;
}

function isApiEnvelope<T>(payload: unknown): payload is ApiEnvelope<T> {
  return typeof payload === 'object' && payload !== null && 'code' in payload && ('message' in payload || 'msg' in payload);
}

function extractPayloadMessage(payload: unknown, fallback: string): string {
  if (isApiEnvelope<unknown>(payload)) {
    return payload.message || (payload as { msg?: string }).msg || fallback;
  }

  if (typeof payload === 'object' && payload !== null && 'message' in payload) {
    const message = String((payload as { message?: unknown }).message || '');

    if (message.trim() !== '') {
      return message;
    }
  }

  return fallback;
}

function collectPayloadRecords(payload: unknown): Record<string, unknown>[] {
  const records: Record<string, unknown>[] = [];

  if (isRecord(payload)) {
    records.push(payload);

    if (isRecord(payload.data)) {
      records.push(payload.data);
    }
  }

  return records;
}

function extractPayloadCode(payload: unknown): number | undefined {
  if (!isRecord(payload) || !('code' in payload)) {
    return undefined;
  }

  const code = Number(payload.code);
  return Number.isFinite(code) ? code : undefined;
}

function extractBooleanFlag(payload: unknown, keys: string[]): boolean {
  return collectPayloadRecords(payload).some((record) =>
    keys.some((key) => {
      const value = record[key];
      return value === true || value === 1 || value === '1';
    }),
  );
}

function extractStringFlag(payload: unknown, keys: string[]): string {
  for (const record of collectPayloadRecords(payload)) {
    for (const key of keys) {
      const value = record[key];

      if (typeof value === 'string' && value.trim() !== '') {
        return value;
      }
    }
  }

  return '';
}

function readTokenFromStoragePayload(payload: unknown): string {
  if (typeof payload === 'string' && payload.trim() !== '') {
    try {
      const parsed = JSON.parse(payload) as { token?: string };
      return parsed.token || '';
    } catch {
      return payload;
    }
  }

  if (typeof payload === 'object' && payload !== null && 'token' in payload) {
    const token = (payload as { token?: unknown }).token;
    return typeof token === 'string' ? token : '';
  }

  return '';
}

function readStorage(key: string): unknown {
  const uniRuntime = getUniRuntime();

  if (uniRuntime?.getStorageSync) {
    try {
      return uniRuntime.getStorageSync(key);
    } catch (error) {
      console.warn(`Failed to read "${key}" from UniApp storage.`, error);
    }
  }

  if (typeof globalThis.localStorage !== 'undefined') {
    try {
      return globalThis.localStorage.getItem(key);
    } catch (error) {
      console.warn(`Failed to read "${key}" from localStorage.`, error);
    }
  }

  return null;
}

function writeStorage(key: string, value: unknown): void {
  const uniRuntime = getUniRuntime();

  if (uniRuntime?.setStorageSync) {
    try {
      uniRuntime.setStorageSync(key, value);
      return;
    } catch (error) {
      console.warn(`Failed to write "${key}" into UniApp storage.`, error);
    }
  }

  if (typeof globalThis.localStorage !== 'undefined') {
    try {
      const normalized = typeof value === 'string' ? value : JSON.stringify(value);
      globalThis.localStorage.setItem(key, normalized);
    } catch (error) {
      console.warn(`Failed to write "${key}" into localStorage.`, error);
    }
  }
}

function removeStorage(key: string): void {
  const uniRuntime = getUniRuntime();

  if (uniRuntime?.removeStorageSync) {
    try {
      uniRuntime.removeStorageSync(key);
      return;
    } catch (error) {
      console.warn(`Failed to remove "${key}" from UniApp storage.`, error);
    }
  }

  if (typeof globalThis.localStorage !== 'undefined') {
    try {
      globalThis.localStorage.removeItem(key);
    } catch (error) {
      console.warn(`Failed to remove "${key}" from localStorage.`, error);
    }
  }
}

function parseStoragePayload<T extends Record<string, unknown>>(payload: unknown): T {
  if (typeof payload === 'string' && payload.trim() !== '') {
    try {
      return JSON.parse(payload) as T;
    } catch {
      return {} as T;
    }
  }

  if (isRecord(payload)) {
    return payload as T;
  }

  return {} as T;
}

function getStoredToken(): string {
  return readTokenFromStoragePayload(readStorage(USER_SESSION_STORAGE_KEY));
}

export function readUserSession(): UserSessionPayload {
  return parseStoragePayload<UserSessionPayload>(readStorage(USER_SESSION_STORAGE_KEY));
}

export function saveUserSession(session: UserSessionPayload): UserSessionPayload {
  writeStorage(USER_SESSION_STORAGE_KEY, session);

  const legacyUserInfo = {
    ...session,
    token: session.token || '',
  };

  writeStorage('userInfo', legacyUserInfo);
  writeStorage('isLogin', Boolean(session.token));

  return session;
}

export function clearUserSession(): void {
  removeStorage(USER_SESSION_STORAGE_KEY);
  removeStorage('userInfo');
  removeStorage('isLogin');
}

export function readCachedUserProfile<T extends Record<string, unknown>>(): T | null {
  const payload = parseStoragePayload<T>(readStorage(USER_PROFILE_STORAGE_KEY));
  return Object.keys(payload).length > 0 ? payload : null;
}

export function saveCachedUserProfile<T extends Record<string, unknown>>(profile: T): T {
  writeStorage(USER_PROFILE_STORAGE_KEY, profile);
  writeStorage('userInfo2', profile);
  return profile;
}

export function clearCachedUserProfile(): void {
  removeStorage(USER_PROFILE_STORAGE_KEY);
  removeStorage('userInfo2');
}

export function configureUserApiHooks(hooks: Partial<UserApiHooks>): void {
  userApiHooks = {
    ...userApiHooks,
    ...hooks,
  };
}

export function configureUserApiRuntime(config: Partial<UserApiRuntimeConfig>): void {
  userApiRuntimeConfig = {
    ...userApiRuntimeConfig,
    ...config,
  };
}

export function readUserApiRuntimeConfig(): UserApiRuntimeConfig {
  return {
    ...userApiRuntimeConfig,
  };
}

function pushRequestDiagnostic(diagnostic: UserApiRequestDiagnostic): void {
  requestDiagnostics.unshift(diagnostic);

  if (requestDiagnostics.length > MAX_REQUEST_DIAGNOSTICS) {
    requestDiagnostics.length = MAX_REQUEST_DIAGNOSTICS;
  }
}

export function readUserApiDiagnostics(): UserApiRequestDiagnostic[] {
  return requestDiagnostics.map((item) => ({ ...item }));
}

function appendQuery(url: string, query?: QueryParams): string {
  if (!query) {
    return url;
  }

  const queryParts: string[] = [];

  Object.entries(query).forEach(([key, rawValue]) => {
    if (Array.isArray(rawValue)) {
      rawValue
        .filter((value): value is string | number | boolean => value !== null && value !== undefined)
        .forEach((value) => {
          queryParts.push(`${encodeURIComponent(key)}=${encodeURIComponent(String(value))}`);
        });
      return;
    }

    if (rawValue === null || rawValue === undefined) {
      return;
    }

    queryParts.push(`${encodeURIComponent(key)}=${encodeURIComponent(String(rawValue))}`);
  });

  const queryString = queryParts.join('&');

  if (!queryString) {
    return url;
  }

  return `${url}${url.includes('?') ? '&' : '?'}${queryString}`;
}

function resolveUrl(path: string, baseURL?: string, query?: QueryParams): string {
  const normalizedPath = path.startsWith('http://') || path.startsWith('https://')
    ? path
    : `${baseURL || userApiRuntimeConfig.baseURL || USER_API_BASE_URL}${path.startsWith('/') ? path : `/${path}`}`;

  return appendQuery(normalizedPath, query);
}

function debugRequest(phase: 'request' | 'response' | 'error', payload: Record<string, unknown>): void {
  if (!userApiRuntimeConfig.debug) {
    return;
  }

  console.info(`[user-api:${phase}]`, payload);
}

function normalizeNetworkError(error: unknown): ApiError {
  if (error instanceof ApiError) {
    return error;
  }

  const message = error instanceof Error ? error.message : 'Request failed.';
  return new ApiError(message, {
    kind: 'NETWORK',
    payload: error,
  });
}

export function getApiErrorMessage(error: unknown, fallback = 'Request failed.'): string {
  if (error instanceof ApiError) {
    return error.message || fallback;
  }

  if (error instanceof Error) {
    return error.message || fallback;
  }

  return fallback;
}

async function parseResponseBody(response: Response): Promise<unknown> {
  const contentType = response.headers.get('content-type') || '';

  if (contentType.includes('application/json')) {
    return response.json();
  }

  const text = await response.text();

  if (!text) {
    return null;
  }

  try {
    return JSON.parse(text) as unknown;
  } catch {
    return {
      message: text,
    };
  }
}

async function performFetchRequest(
  resolvedUrl: string,
  method: HttpMethod,
  headers: Record<string, string>,
  data: unknown,
): Promise<HttpResponsePayload> {
  const response = await fetch(resolvedUrl, {
    method,
    headers,
    body: data === undefined ? undefined : JSON.stringify(data),
  });

  return {
    statusCode: response.status,
    data: await parseResponseBody(response),
  };
}

function classifyApiErrorKind(payload: unknown, status: number, url: string): ApiErrorKind {
  const code = extractPayloadCode(payload);

  if (status === 401 || status === 403 || (code !== undefined && AUTH_EXPIRED_CODES.has(code))) {
    return 'AUTH_EXPIRED';
  }

  if (
    extractBooleanFlag(payload, ['requires_bind_mobile', 'requiresBindMobile'])
    || (code !== undefined && REQUIRES_BIND_CODES.has(code))
  ) {
    return 'REQUIRES_BIND_MOBILE';
  }

  const effectiveStatus = extractStringFlag(payload, [
    'effective_status',
    'effectiveStatus',
    'business_status',
    'businessStatus',
  ]).toUpperCase();

  if (
    extractBooleanFlag(payload, ['store_closed', 'storeClosed', 'store_suspended', 'storeSuspended'])
    || (code !== undefined && STORE_CLOSED_CODES.has(code))
    || ['PAUSED', 'CLOSED', 'MAINTENANCE_UPGRADE', 'STOPPED'].includes(effectiveStatus)
  ) {
    return 'STORE_CLOSED';
  }

  const roomState = extractStringFlag(payload, ['room_state', 'roomState', 'status', 'current_status']).toUpperCase();

  if (
    extractBooleanFlag(payload, ['room_unavailable', 'roomUnavailable', 'not_available', 'notAvailable'])
    || (code !== undefined && ROOM_UNAVAILABLE_CODES.has(code))
    || ['LOCKED', 'MAINTENANCE', 'RENOVATION', 'CLEANING', 'DISABLED'].includes(roomState)
  ) {
    return 'ROOM_UNAVAILABLE';
  }

  if (
    extractBooleanFlag(payload, ['price_rule_missing', 'priceRuleMissing', 'missing_price_rule', 'missingPriceRule'])
    || (code !== undefined && PRICE_RULE_MISSING_CODES.has(code))
  ) {
    return 'PRICE_RULE_MISSING';
  }

  if (url.includes('/auth/')) {
    return 'LOGIN_FAILED';
  }

  return status >= 400 ? 'HTTP' : 'BUSINESS';
}

function handleUnifiedError(error: ApiError, config: RequestConfig): void {
  if (config.skipAuthFailureHandling) {
    return;
  }

  if (error.kind === 'AUTH_EXPIRED') {
    clearUserSession();
    clearCachedUserProfile();
    userApiHooks.onTokenExpired?.(error);
    return;
  }

  if (error.kind === 'REQUIRES_BIND_MOBILE') {
    userApiHooks.onRequiresBindMobile?.(error);
    return;
  }

  if (error.kind === 'STORE_CLOSED') {
    userApiHooks.onStoreClosed?.(error);
    return;
  }

  if (error.kind === 'ROOM_UNAVAILABLE') {
    userApiHooks.onRoomUnavailable?.(error);
    return;
  }

  if (error.kind === 'PRICE_RULE_MISSING') {
    userApiHooks.onPriceRuleMissing?.(error);
    return;
  }

  if (error.kind === 'LOGIN_FAILED') {
    userApiHooks.onLoginFailure?.(error);
    return;
  }

  if (error.kind === 'NETWORK') {
    userApiHooks.onNetworkError?.(error);
  }
}

async function request<T>(config: RequestConfig): Promise<T> {
  const uniRuntime = getUniRuntime();

  const method = config.method || 'GET';
  const token = getStoredToken();
  const resolvedUrl = resolveUrl(config.url, config.baseURL, config.query);
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    ...config.headers,
  };

  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  if (config.idempotencyKey) {
    headers['X-Idempotency-Key'] = config.idempotencyKey;
  }

  debugRequest('request', {
    url: resolvedUrl,
    method,
    hasToken: Boolean(token),
    headers,
    transport: uniRuntime?.request ? 'uni.request' : 'fetch',
  });

  let response: HttpResponsePayload;

  try {
    response = uniRuntime?.request
      ? await new Promise<HttpResponsePayload>((resolve, reject) => {
          uniRuntime.request?.({
            url: resolvedUrl,
            method,
            data: config.data,
            header: headers,
            success: resolve,
            fail: reject,
          });
        })
      : await performFetchRequest(resolvedUrl, method, headers, config.data);
  } catch (error) {
    const normalized = normalizeNetworkError(error);
    debugRequest('error', {
      url: resolvedUrl,
      method,
      message: normalized.message,
    });
    pushRequestDiagnostic({
      url: resolvedUrl,
      method,
      status: null,
      traceId: normalized.traceId || '',
      errorKind: normalized.kind,
      message: normalized.message,
      hasToken: Boolean(token),
      timestamp: new Date().toISOString(),
    });
    userApiHooks.onNetworkError?.(normalized);
    throw normalized;
  }

  debugRequest('response', {
    url: resolvedUrl,
    method,
    statusCode: response.statusCode,
  });

  if (response.statusCode >= 400) {
    const error = new ApiError(extractPayloadMessage(response.data, 'Request failed.'), {
      code:
        typeof response.data === 'object' && response.data !== null && 'code' in response.data
          ? Number((response.data as { code?: unknown }).code)
          : undefined,
      traceId:
        typeof response.data === 'object' && response.data !== null && 'trace_id' in response.data
          ? String((response.data as { trace_id?: unknown }).trace_id || '')
          : undefined,
      status: response.statusCode,
      kind: classifyApiErrorKind(response.data, response.statusCode, config.url),
      payload: response.data,
    });

    pushRequestDiagnostic({
      url: resolvedUrl,
      method,
      status: response.statusCode,
      traceId: error.traceId || '',
      errorKind: error.kind,
      message: error.message,
      hasToken: Boolean(token),
      timestamp: new Date().toISOString(),
    });
    handleUnifiedError(error, config);
    throw error;
  }

  if (isApiEnvelope<T>(response.data)) {
    const envelopeMessage = response.data.message || ((response.data as { msg?: string }).msg ?? '');

    if (response.data.code !== 0) {
      const error = new ApiError(envelopeMessage || 'Business request failed.', {
        code: response.data.code,
        traceId: response.data.trace_id,
        status: response.statusCode,
        kind: classifyApiErrorKind(response.data, response.statusCode, config.url),
        payload: response.data,
      });

      pushRequestDiagnostic({
        url: resolvedUrl,
        method,
        status: response.statusCode,
        traceId: error.traceId || '',
        errorKind: error.kind,
        message: error.message,
        hasToken: Boolean(token),
        timestamp: new Date().toISOString(),
      });
      handleUnifiedError(error, config);
      throw error;
    }

    pushRequestDiagnostic({
      url: resolvedUrl,
      method,
      status: response.statusCode,
      traceId: response.data.trace_id || '',
      errorKind: 'OK',
      message: envelopeMessage || 'ok',
      hasToken: Boolean(token),
      timestamp: new Date().toISOString(),
    });
    return response.data.data;
  }

  pushRequestDiagnostic({
    url: resolvedUrl,
    method,
    status: response.statusCode,
    traceId: '',
    errorKind: 'OK',
    message: 'ok',
    hasToken: Boolean(token),
    timestamp: new Date().toISOString(),
  });
  return response.data as T;
}

export const http = {
  request,
  get<T>(url: string, options?: RequestOptions) {
    return request<T>({
      ...options,
      method: 'GET',
      url,
    });
  },
  post<T>(url: string, data?: unknown, options?: RequestOptions) {
    return request<T>({
      ...options,
      method: 'POST',
      url,
      data,
    });
  },
  put<T>(url: string, data?: unknown, options?: RequestOptions) {
    return request<T>({
      ...options,
      method: 'PUT',
      url,
      data,
    });
  },
  patch<T>(url: string, data?: unknown, options?: RequestOptions) {
    return request<T>({
      ...options,
      method: 'PATCH',
      url,
      data,
    });
  },
  delete<T>(url: string, options?: RequestOptions) {
    return request<T>({
      ...options,
      method: 'DELETE',
      url,
    });
  },
};
