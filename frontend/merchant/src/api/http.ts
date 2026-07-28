export interface ApiEnvelope<T> {
  code: number;
  message: string;
  data: T;
  trace_id?: string;
}

export type ApiErrorKind =
  | 'AUTH_EXPIRED'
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

export interface MerchantSessionPayload extends Record<string, unknown> {
  token?: string;
  sessionId?: string;
  session_id?: string;
  currentStoreId?: string | number | null;
  current_store_id?: string | number | null;
  storeId?: string | number | null;
  store_id?: string | number | null;
  storeAuthcode?: string | null;
  store_authcode?: string | null;
}

export interface MerchantApiHooks {
  onTokenExpired?: (error: ApiError) => void;
  onStoreClosed?: (error: ApiError) => void;
  onRoomUnavailable?: (error: ApiError) => void;
  onPriceRuleMissing?: (error: ApiError) => void;
}

export interface MerchantApiRuntimeConfig {
  baseURL?: string;
  debug?: boolean;
}

export interface MerchantApiRequestDiagnostic {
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
  storeId?: string | number | null;
  skipUnifiedErrorHandling?: boolean;
  successCodes?: number[];
  unwrapData?: boolean;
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

interface WxRuntime {
  request?: (options: {
    url: string;
    method?: HttpMethod | Lowercase<HttpMethod>;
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

const MERCHANT_SESSION_STORAGE_KEY = 'supereggshell-merchant-session';
const MERCHANT_API_BASE_URL = '/api/merchant';
const AUTH_EXPIRED_CODES = new Set([401, 403, 10001, 10002]);
const STORE_CLOSED_CODES = new Set([42301, 42302, 46001]);
const ROOM_UNAVAILABLE_CODES = new Set([40901, 40902, 46002]);
const PRICE_RULE_MISSING_CODES = new Set([40421, 46003]);

let merchantApiHooks: MerchantApiHooks = {};
let merchantApiRuntimeConfig: MerchantApiRuntimeConfig = {};
const requestDiagnostics: MerchantApiRequestDiagnostic[] = [];
const MAX_REQUEST_DIAGNOSTICS = 20;

function getUniRuntime(): UniRuntime | undefined {
  const runtime = globalThis as { uni?: UniRuntime; wx?: WxRuntime };

  if (runtime.uni?.request || runtime.uni?.getStorageSync) {
    return runtime.uni;
  }

  if (runtime.wx) {
    return {
      request: runtime.wx.request
        ? (options) => {
            runtime.wx?.request?.({
              ...options,
              method: options.method,
            });
          }
        : undefined,
      getStorageSync: runtime.wx.getStorageSync,
      setStorageSync: runtime.wx.setStorageSync,
      removeStorageSync: runtime.wx.removeStorageSync,
    };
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
        return value.trim();
      }
    }
  }

  return '';
}

function readStorage(key: string): string | null {
  const runtime = getUniRuntime();

  if (runtime?.getStorageSync) {
    try {
      const value = runtime.getStorageSync(key);

      if (typeof value === 'string' && value.trim() !== '') {
        return value;
      }

      if (value && typeof value === 'object') {
        return JSON.stringify(value);
      }
    } catch (error) {
      console.warn(`Failed to read uni storage item "${key}".`, error);
    }
  }

  if (typeof globalThis.localStorage === 'undefined') {
    return null;
  }

  try {
    return globalThis.localStorage.getItem(key);
  } catch (error) {
    console.warn(`Failed to read localStorage item "${key}".`, error);
    return null;
  }
}

function writeStorage(key: string, value: unknown): void {
  const runtime = getUniRuntime();

  if (runtime?.setStorageSync) {
    try {
      runtime.setStorageSync(key, value);
    } catch (error) {
      console.warn(`Failed to write uni storage item "${key}".`, error);
    }
  }

  if (typeof globalThis.localStorage === 'undefined') {
    return;
  }

  try {
    const normalized = typeof value === 'string' ? value : JSON.stringify(value);
    globalThis.localStorage.setItem(key, normalized);
  } catch (error) {
    console.warn(`Failed to write localStorage item "${key}".`, error);
  }
}

function removeStorage(key: string): void {
  const runtime = getUniRuntime();

  if (runtime?.removeStorageSync) {
    try {
      runtime.removeStorageSync(key);
    } catch (error) {
      console.warn(`Failed to remove uni storage item "${key}".`, error);
    }
  }

  if (typeof globalThis.localStorage === 'undefined') {
    return;
  }

  try {
    globalThis.localStorage.removeItem(key);
  } catch (error) {
    console.warn(`Failed to remove localStorage item "${key}".`, error);
  }
}

export function readMerchantSession(): MerchantSessionPayload {
  const raw = readStorage(MERCHANT_SESSION_STORAGE_KEY);

  if (!raw) {
    return {};
  }

  try {
    return JSON.parse(raw) as MerchantSessionPayload;
  } catch (error) {
    console.warn('Failed to parse merchant session.', error);
    return {};
  }
}

export function saveMerchantSession(session: MerchantSessionPayload): MerchantSessionPayload {
  writeStorage(MERCHANT_SESSION_STORAGE_KEY, session);
  return session;
}

export function clearMerchantSession(): void {
  removeStorage(MERCHANT_SESSION_STORAGE_KEY);
}

function getStoredToken(): string {
  const session = readMerchantSession();
  return typeof session.token === 'string' ? session.token : '';
}

function getCurrentStoreId(): string | number | null {
  const session = readMerchantSession();

  return session.currentStoreId ?? session.current_store_id ?? session.storeId ?? session.store_id ?? null;
}

function getCurrentSessionId(): string {
  const session = readMerchantSession();

  if (typeof session.sessionId === 'string' && session.sessionId.trim() !== '') {
    return session.sessionId.trim();
  }

  if (typeof session.session_id === 'string' && session.session_id.trim() !== '') {
    return session.session_id.trim();
  }

  return '';
}

export function configureMerchantApiHooks(hooks: Partial<MerchantApiHooks>): void {
  merchantApiHooks = {
    ...merchantApiHooks,
    ...hooks,
  };
}

export function configureMerchantApiRuntime(config: Partial<MerchantApiRuntimeConfig>): void {
  merchantApiRuntimeConfig = {
    ...merchantApiRuntimeConfig,
    ...config,
  };
}

export function readMerchantApiRuntimeConfig(): MerchantApiRuntimeConfig {
  return { ...merchantApiRuntimeConfig };
}

function debugRequest(stage: string, payload: Record<string, unknown>): void {
  if (!merchantApiRuntimeConfig.debug) {
    return;
  }

  console.info(`[merchant-api:${stage}]`, payload);
}

function pushRequestDiagnostic(diagnostic: MerchantApiRequestDiagnostic): void {
  requestDiagnostics.unshift(diagnostic);

  if (requestDiagnostics.length > MAX_REQUEST_DIAGNOSTICS) {
    requestDiagnostics.length = MAX_REQUEST_DIAGNOSTICS;
  }
}

export function readMerchantApiDiagnostics(): MerchantApiRequestDiagnostic[] {
  return [...requestDiagnostics];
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

  if (queryParts.length === 0) {
    return url;
  }

  return `${url}${url.includes('?') ? '&' : '?'}${queryParts.join('&')}`;
}

function resolveUrl(path: string, baseURL?: string, query?: QueryParams): string {
  const resolvedBaseUrl = baseURL || merchantApiRuntimeConfig.baseURL;
  const normalizedPath = path.startsWith('http://') || path.startsWith('https://') || path.startsWith('/api/')
    ? path
    : `${resolvedBaseUrl || MERCHANT_API_BASE_URL}${path.startsWith('/') ? path : `/${path}`}`;

  return appendQuery(normalizedPath, query);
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

function classifyApiErrorKind(payload: unknown, status: number): ApiErrorKind {
  const code = extractPayloadCode(payload);

  if (status === 401 || status === 403 || (code !== undefined && AUTH_EXPIRED_CODES.has(code))) {
    return 'AUTH_EXPIRED';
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

  return status >= 400 ? 'HTTP' : 'BUSINESS';
}

function handleUnifiedError(error: ApiError, config: RequestConfig): void {
  if (config.skipUnifiedErrorHandling) {
    return;
  }

  if (error.kind === 'AUTH_EXPIRED') {
    clearMerchantSession();
    merchantApiHooks.onTokenExpired?.(error);
    return;
  }

  if (error.kind === 'STORE_CLOSED') {
    merchantApiHooks.onStoreClosed?.(error);
    return;
  }

  if (error.kind === 'ROOM_UNAVAILABLE') {
    merchantApiHooks.onRoomUnavailable?.(error);
    return;
  }

  if (error.kind === 'PRICE_RULE_MISSING') {
    merchantApiHooks.onPriceRuleMissing?.(error);
  }
}

async function request<T>(config: RequestConfig): Promise<T> {
  const uniRuntime = getUniRuntime();
  const token = getStoredToken();
  const method = config.method || 'GET';
  const resolvedUrl = resolveUrl(config.url, config.baseURL, config.query);
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    ...config.headers,
  };

  if (config.data !== undefined) {
    headers['Content-Type'] = 'application/json';
  }

  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  const sessionId = getCurrentSessionId();
  if (sessionId) {
    headers['X-Session-Id'] = sessionId;
  }

  if (config.idempotencyKey) {
    headers['X-Idempotency-Key'] = config.idempotencyKey;
  }

  const storeId = config.storeId ?? getCurrentStoreId();

  if (storeId !== null && storeId !== undefined && storeId !== '') {
    headers['X-Store-Id'] = String(storeId);
  }

  let response: HttpResponsePayload;

  try {
    debugRequest('request', {
      url: resolvedUrl,
      method,
      hasToken: Boolean(token),
      transport: uniRuntime?.request ? 'uni.request' : 'fetch',
    });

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
    throw normalized;
  }

  debugRequest('response', {
    url: resolvedUrl,
    method,
    statusCode: response.statusCode,
  });

  if (response.statusCode >= 400) {
    const error = new ApiError(extractPayloadMessage(response.data, 'Request failed.'), {
      code: isApiEnvelope<unknown>(response.data) ? response.data.code : extractPayloadCode(response.data),
      traceId: isApiEnvelope<unknown>(response.data) ? response.data.trace_id : undefined,
      status: response.statusCode,
      kind: classifyApiErrorKind(response.data, response.statusCode),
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
    const successCodes = new Set(config.successCodes && config.successCodes.length > 0 ? config.successCodes : [0]);
    const envelopeMessage = response.data.message || ((response.data as { msg?: string }).msg ?? '');

    if (!successCodes.has(response.data.code)) {
      const error = new ApiError(envelopeMessage || 'Business request failed.', {
        code: response.data.code,
        traceId: response.data.trace_id,
        status: response.statusCode,
        kind: classifyApiErrorKind(response.data, response.statusCode),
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

    if (config.unwrapData === false) {
      return response.data as T;
    }

    if (Object.prototype.hasOwnProperty.call(response.data, 'data')) {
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
      return response.data.data as T;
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
    return response.data as T;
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
