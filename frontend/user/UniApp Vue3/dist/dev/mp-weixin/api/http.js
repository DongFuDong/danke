"use strict";
class ApiError extends Error {
  constructor(message, options) {
    super(message);
    this.name = "ApiError";
    this.code = options == null ? void 0 : options.code;
    this.traceId = options == null ? void 0 : options.traceId;
    this.status = options == null ? void 0 : options.status;
    this.kind = (options == null ? void 0 : options.kind) || "BUSINESS";
    this.payload = options == null ? void 0 : options.payload;
  }
}
const USER_SESSION_STORAGE_KEY = "supereggshell-user-session";
const USER_PROFILE_STORAGE_KEY = "supereggshell-user-profile";
const USER_API_BASE_URL = "/api/user";
const AUTH_EXPIRED_CODES = /* @__PURE__ */ new Set([401, 403, 10001, 10002]);
const REQUIRES_BIND_CODES = /* @__PURE__ */ new Set([428, 505, 10003]);
const STORE_CLOSED_CODES = /* @__PURE__ */ new Set([42301, 42302, 46001]);
const ROOM_UNAVAILABLE_CODES = /* @__PURE__ */ new Set([40901, 40902, 46002]);
const PRICE_RULE_MISSING_CODES = /* @__PURE__ */ new Set([40421, 46003]);
let userApiHooks = {};
let userApiRuntimeConfig = {};
const requestDiagnostics = [];
const MAX_REQUEST_DIAGNOSTICS = 20;
function getUniRuntime() {
  const runtime = globalThis;
  if (runtime.uni) {
    return runtime.uni;
  }
  if (runtime.wx) {
    return runtime.wx;
  }
  return void 0;
}
function isRecord(payload) {
  return typeof payload === "object" && payload !== null;
}
function isApiEnvelope(payload) {
  return typeof payload === "object" && payload !== null && "code" in payload && ("message" in payload || "msg" in payload);
}
function extractPayloadMessage(payload, fallback) {
  if (isApiEnvelope(payload)) {
    return payload.message || payload.msg || fallback;
  }
  if (typeof payload === "object" && payload !== null && "message" in payload) {
    const message = String(payload.message || "");
    if (message.trim() !== "") {
      return message;
    }
  }
  return fallback;
}
function collectPayloadRecords(payload) {
  const records = [];
  if (isRecord(payload)) {
    records.push(payload);
    if (isRecord(payload.data)) {
      records.push(payload.data);
    }
  }
  return records;
}
function extractPayloadCode(payload) {
  if (!isRecord(payload) || !("code" in payload)) {
    return void 0;
  }
  const code = Number(payload.code);
  return Number.isFinite(code) ? code : void 0;
}
function extractBooleanFlag(payload, keys) {
  return collectPayloadRecords(payload).some(
    (record) => keys.some((key) => {
      const value = record[key];
      return value === true || value === 1 || value === "1";
    })
  );
}
function extractStringFlag(payload, keys) {
  for (const record of collectPayloadRecords(payload)) {
    for (const key of keys) {
      const value = record[key];
      if (typeof value === "string" && value.trim() !== "") {
        return value;
      }
    }
  }
  return "";
}
function readTokenFromStoragePayload(payload) {
  if (typeof payload === "string" && payload.trim() !== "") {
    try {
      const parsed = JSON.parse(payload);
      return parsed.token || "";
    } catch {
      return payload;
    }
  }
  if (typeof payload === "object" && payload !== null && "token" in payload) {
    const token = payload.token;
    return typeof token === "string" ? token : "";
  }
  return "";
}
function readStorage(key) {
  const uniRuntime = getUniRuntime();
  if (uniRuntime == null ? void 0 : uniRuntime.getStorageSync) {
    try {
      return uniRuntime.getStorageSync(key);
    } catch (error) {
      console.warn(`Failed to read "${key}" from UniApp storage.`, error);
    }
  }
  if (typeof globalThis.localStorage !== "undefined") {
    try {
      return globalThis.localStorage.getItem(key);
    } catch (error) {
      console.warn(`Failed to read "${key}" from localStorage.`, error);
    }
  }
  return null;
}
function writeStorage(key, value) {
  const uniRuntime = getUniRuntime();
  if (uniRuntime == null ? void 0 : uniRuntime.setStorageSync) {
    try {
      uniRuntime.setStorageSync(key, value);
      return;
    } catch (error) {
      console.warn(`Failed to write "${key}" into UniApp storage.`, error);
    }
  }
  if (typeof globalThis.localStorage !== "undefined") {
    try {
      const normalized = typeof value === "string" ? value : JSON.stringify(value);
      globalThis.localStorage.setItem(key, normalized);
    } catch (error) {
      console.warn(`Failed to write "${key}" into localStorage.`, error);
    }
  }
}
function removeStorage(key) {
  const uniRuntime = getUniRuntime();
  if (uniRuntime == null ? void 0 : uniRuntime.removeStorageSync) {
    try {
      uniRuntime.removeStorageSync(key);
      return;
    } catch (error) {
      console.warn(`Failed to remove "${key}" from UniApp storage.`, error);
    }
  }
  if (typeof globalThis.localStorage !== "undefined") {
    try {
      globalThis.localStorage.removeItem(key);
    } catch (error) {
      console.warn(`Failed to remove "${key}" from localStorage.`, error);
    }
  }
}
function parseStoragePayload(payload) {
  if (typeof payload === "string" && payload.trim() !== "") {
    try {
      return JSON.parse(payload);
    } catch {
      return {};
    }
  }
  if (isRecord(payload)) {
    return payload;
  }
  return {};
}
function getStoredToken() {
  return readTokenFromStoragePayload(readStorage(USER_SESSION_STORAGE_KEY));
}
function readUserSession() {
  return parseStoragePayload(readStorage(USER_SESSION_STORAGE_KEY));
}
function saveUserSession(session) {
  writeStorage(USER_SESSION_STORAGE_KEY, session);
  const legacyUserInfo = {
    ...session,
    token: session.token || ""
  };
  writeStorage("userInfo", legacyUserInfo);
  writeStorage("isLogin", Boolean(session.token));
  return session;
}
function clearUserSession() {
  removeStorage(USER_SESSION_STORAGE_KEY);
  removeStorage("userInfo");
  removeStorage("isLogin");
}
function readCachedUserProfile() {
  const payload = parseStoragePayload(readStorage(USER_PROFILE_STORAGE_KEY));
  return Object.keys(payload).length > 0 ? payload : null;
}
function saveCachedUserProfile(profile) {
  writeStorage(USER_PROFILE_STORAGE_KEY, profile);
  writeStorage("userInfo2", profile);
  return profile;
}
function clearCachedUserProfile() {
  removeStorage(USER_PROFILE_STORAGE_KEY);
  removeStorage("userInfo2");
}
function configureUserApiHooks(hooks) {
  userApiHooks = {
    ...userApiHooks,
    ...hooks
  };
}
function configureUserApiRuntime(config) {
  userApiRuntimeConfig = {
    ...userApiRuntimeConfig,
    ...config
  };
}
function pushRequestDiagnostic(diagnostic) {
  requestDiagnostics.unshift(diagnostic);
  if (requestDiagnostics.length > MAX_REQUEST_DIAGNOSTICS) {
    requestDiagnostics.length = MAX_REQUEST_DIAGNOSTICS;
  }
}
function readUserApiDiagnostics() {
  return requestDiagnostics.map((item) => ({ ...item }));
}
function appendQuery(url, query) {
  if (!query) {
    return url;
  }
  const queryParts = [];
  Object.entries(query).forEach(([key, rawValue]) => {
    if (Array.isArray(rawValue)) {
      rawValue.filter((value) => value !== null && value !== void 0).forEach((value) => {
        queryParts.push(`${encodeURIComponent(key)}=${encodeURIComponent(String(value))}`);
      });
      return;
    }
    if (rawValue === null || rawValue === void 0) {
      return;
    }
    queryParts.push(`${encodeURIComponent(key)}=${encodeURIComponent(String(rawValue))}`);
  });
  const queryString = queryParts.join("&");
  if (!queryString) {
    return url;
  }
  return `${url}${url.includes("?") ? "&" : "?"}${queryString}`;
}
function resolveUrl(path, baseURL, query) {
  const normalizedPath = path.startsWith("http://") || path.startsWith("https://") ? path : `${baseURL || userApiRuntimeConfig.baseURL || USER_API_BASE_URL}${path.startsWith("/") ? path : `/${path}`}`;
  return appendQuery(normalizedPath, query);
}
function debugRequest(phase, payload) {
  if (!userApiRuntimeConfig.debug) {
    return;
  }
  console.info(`[user-api:${phase}]`, payload);
}
function normalizeNetworkError(error) {
  if (error instanceof ApiError) {
    return error;
  }
  const message = error instanceof Error ? error.message : "Request failed.";
  return new ApiError(message, {
    kind: "NETWORK",
    payload: error
  });
}
function getApiErrorMessage(error, fallback = "Request failed.") {
  if (error instanceof ApiError) {
    return error.message || fallback;
  }
  if (error instanceof Error) {
    return error.message || fallback;
  }
  return fallback;
}
async function parseResponseBody(response) {
  const contentType = response.headers.get("content-type") || "";
  if (contentType.includes("application/json")) {
    return response.json();
  }
  const text = await response.text();
  if (!text) {
    return null;
  }
  try {
    return JSON.parse(text);
  } catch {
    return {
      message: text
    };
  }
}
async function performFetchRequest(resolvedUrl, method, headers, data) {
  const response = await fetch(resolvedUrl, {
    method,
    headers,
    body: data === void 0 ? void 0 : JSON.stringify(data)
  });
  return {
    statusCode: response.status,
    data: await parseResponseBody(response)
  };
}
function classifyApiErrorKind(payload, status, url) {
  const code = extractPayloadCode(payload);
  if (status === 401 || status === 403 || code !== void 0 && AUTH_EXPIRED_CODES.has(code)) {
    return "AUTH_EXPIRED";
  }
  if (extractBooleanFlag(payload, ["requires_bind_mobile", "requiresBindMobile"]) || code !== void 0 && REQUIRES_BIND_CODES.has(code)) {
    return "REQUIRES_BIND_MOBILE";
  }
  const effectiveStatus = extractStringFlag(payload, [
    "effective_status",
    "effectiveStatus",
    "business_status",
    "businessStatus"
  ]).toUpperCase();
  if (extractBooleanFlag(payload, ["store_closed", "storeClosed", "store_suspended", "storeSuspended"]) || code !== void 0 && STORE_CLOSED_CODES.has(code) || ["PAUSED", "CLOSED", "MAINTENANCE_UPGRADE", "STOPPED"].includes(effectiveStatus)) {
    return "STORE_CLOSED";
  }
  const roomState = extractStringFlag(payload, ["room_state", "roomState", "status", "current_status"]).toUpperCase();
  if (extractBooleanFlag(payload, ["room_unavailable", "roomUnavailable", "not_available", "notAvailable"]) || code !== void 0 && ROOM_UNAVAILABLE_CODES.has(code) || ["LOCKED", "MAINTENANCE", "RENOVATION", "CLEANING", "DISABLED"].includes(roomState)) {
    return "ROOM_UNAVAILABLE";
  }
  if (extractBooleanFlag(payload, ["price_rule_missing", "priceRuleMissing", "missing_price_rule", "missingPriceRule"]) || code !== void 0 && PRICE_RULE_MISSING_CODES.has(code)) {
    return "PRICE_RULE_MISSING";
  }
  if (url.includes("/auth/")) {
    return "LOGIN_FAILED";
  }
  return status >= 400 ? "HTTP" : "BUSINESS";
}
function handleUnifiedError(error, config) {
  var _a, _b, _c, _d, _e, _f, _g;
  if (config.skipAuthFailureHandling) {
    return;
  }
  if (error.kind === "AUTH_EXPIRED") {
    clearUserSession();
    clearCachedUserProfile();
    (_a = userApiHooks.onTokenExpired) == null ? void 0 : _a.call(userApiHooks, error);
    return;
  }
  if (error.kind === "REQUIRES_BIND_MOBILE") {
    (_b = userApiHooks.onRequiresBindMobile) == null ? void 0 : _b.call(userApiHooks, error);
    return;
  }
  if (error.kind === "STORE_CLOSED") {
    (_c = userApiHooks.onStoreClosed) == null ? void 0 : _c.call(userApiHooks, error);
    return;
  }
  if (error.kind === "ROOM_UNAVAILABLE") {
    (_d = userApiHooks.onRoomUnavailable) == null ? void 0 : _d.call(userApiHooks, error);
    return;
  }
  if (error.kind === "PRICE_RULE_MISSING") {
    (_e = userApiHooks.onPriceRuleMissing) == null ? void 0 : _e.call(userApiHooks, error);
    return;
  }
  if (error.kind === "LOGIN_FAILED") {
    (_f = userApiHooks.onLoginFailure) == null ? void 0 : _f.call(userApiHooks, error);
    return;
  }
  if (error.kind === "NETWORK") {
    (_g = userApiHooks.onNetworkError) == null ? void 0 : _g.call(userApiHooks, error);
  }
}
async function request(config) {
  var _a;
  const uniRuntime = getUniRuntime();
  const method = config.method || "GET";
  const token = getStoredToken();
  const resolvedUrl = resolveUrl(config.url, config.baseURL, config.query);
  const headers = {
    Accept: "application/json",
    "Content-Type": "application/json",
    "X-Requested-With": "XMLHttpRequest",
    ...config.headers
  };
  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }
  if (config.idempotencyKey) {
    headers["X-Idempotency-Key"] = config.idempotencyKey;
  }
  debugRequest("request", {
    url: resolvedUrl,
    method,
    hasToken: Boolean(token),
    headers,
    transport: (uniRuntime == null ? void 0 : uniRuntime.request) ? "uni.request" : "fetch"
  });
  let response;
  try {
    response = (uniRuntime == null ? void 0 : uniRuntime.request) ? await new Promise((resolve, reject) => {
      var _a2;
      (_a2 = uniRuntime.request) == null ? void 0 : _a2.call(uniRuntime, {
        url: resolvedUrl,
        method,
        data: config.data,
        header: headers,
        success: resolve,
        fail: reject
      });
    }) : await performFetchRequest(resolvedUrl, method, headers, config.data);
  } catch (error) {
    const normalized = normalizeNetworkError(error);
    debugRequest("error", {
      url: resolvedUrl,
      method,
      message: normalized.message
    });
    pushRequestDiagnostic({
      url: resolvedUrl,
      method,
      status: null,
      traceId: normalized.traceId || "",
      errorKind: normalized.kind,
      message: normalized.message,
      hasToken: Boolean(token),
      timestamp: (/* @__PURE__ */ new Date()).toISOString()
    });
    (_a = userApiHooks.onNetworkError) == null ? void 0 : _a.call(userApiHooks, normalized);
    throw normalized;
  }
  debugRequest("response", {
    url: resolvedUrl,
    method,
    statusCode: response.statusCode
  });
  if (response.statusCode >= 400) {
    const error = new ApiError(extractPayloadMessage(response.data, "Request failed."), {
      code: typeof response.data === "object" && response.data !== null && "code" in response.data ? Number(response.data.code) : void 0,
      traceId: typeof response.data === "object" && response.data !== null && "trace_id" in response.data ? String(response.data.trace_id || "") : void 0,
      status: response.statusCode,
      kind: classifyApiErrorKind(response.data, response.statusCode, config.url),
      payload: response.data
    });
    pushRequestDiagnostic({
      url: resolvedUrl,
      method,
      status: response.statusCode,
      traceId: error.traceId || "",
      errorKind: error.kind,
      message: error.message,
      hasToken: Boolean(token),
      timestamp: (/* @__PURE__ */ new Date()).toISOString()
    });
    handleUnifiedError(error, config);
    throw error;
  }
  if (isApiEnvelope(response.data)) {
    const envelopeMessage = response.data.message || (response.data.msg ?? "");
    if (response.data.code !== 0) {
      const error = new ApiError(envelopeMessage || "Business request failed.", {
        code: response.data.code,
        traceId: response.data.trace_id,
        status: response.statusCode,
        kind: classifyApiErrorKind(response.data, response.statusCode, config.url),
        payload: response.data
      });
      pushRequestDiagnostic({
        url: resolvedUrl,
        method,
        status: response.statusCode,
        traceId: error.traceId || "",
        errorKind: error.kind,
        message: error.message,
        hasToken: Boolean(token),
        timestamp: (/* @__PURE__ */ new Date()).toISOString()
      });
      handleUnifiedError(error, config);
      throw error;
    }
    pushRequestDiagnostic({
      url: resolvedUrl,
      method,
      status: response.statusCode,
      traceId: response.data.trace_id || "",
      errorKind: "OK",
      message: envelopeMessage || "ok",
      hasToken: Boolean(token),
      timestamp: (/* @__PURE__ */ new Date()).toISOString()
    });
    return response.data.data;
  }
  pushRequestDiagnostic({
    url: resolvedUrl,
    method,
    status: response.statusCode,
    traceId: "",
    errorKind: "OK",
    message: "ok",
    hasToken: Boolean(token),
    timestamp: (/* @__PURE__ */ new Date()).toISOString()
  });
  return response.data;
}
const http = {
  request,
  get(url, options) {
    return request({
      ...options,
      method: "GET",
      url
    });
  },
  post(url, data, options) {
    return request({
      ...options,
      method: "POST",
      url,
      data
    });
  },
  put(url, data, options) {
    return request({
      ...options,
      method: "PUT",
      url,
      data
    });
  },
  patch(url, data, options) {
    return request({
      ...options,
      method: "PATCH",
      url,
      data
    });
  },
  delete(url, options) {
    return request({
      ...options,
      method: "DELETE",
      url
    });
  }
};
exports.ApiError = ApiError;
exports.clearCachedUserProfile = clearCachedUserProfile;
exports.clearUserSession = clearUserSession;
exports.configureUserApiHooks = configureUserApiHooks;
exports.configureUserApiRuntime = configureUserApiRuntime;
exports.getApiErrorMessage = getApiErrorMessage;
exports.http = http;
exports.readCachedUserProfile = readCachedUserProfile;
exports.readUserApiDiagnostics = readUserApiDiagnostics;
exports.readUserSession = readUserSession;
exports.saveCachedUserProfile = saveCachedUserProfile;
exports.saveUserSession = saveUserSession;
