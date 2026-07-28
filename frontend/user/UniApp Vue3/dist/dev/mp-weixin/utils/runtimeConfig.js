"use strict";
function readCompileTimeString(name, fallback) {
  const runtimeValue = globalThis[name];
  return typeof runtimeValue === "string" && runtimeValue.trim() !== "" ? runtimeValue : fallback;
}
function readCompileTimeBoolean(name, fallback = false) {
  const runtimeValue = globalThis[name];
  return typeof runtimeValue === "boolean" ? runtimeValue : fallback;
}
const DEFAULT_RUNTIME_CONFIG = {
  appEnv: readCompileTimeString("__USER_APP_ENV__", "development"),
  appVersion: readCompileTimeString("__USER_APP_VERSION__", "0.1.0-dev"),
  apiVersion: readCompileTimeString("__USER_API_VERSION__", "v1"),
  analyticsEnabled: readCompileTimeBoolean("__USER_ANALYTICS_ENABLED__", false),
  releaseChannel: readCompileTimeString("__USER_RELEASE_CHANNEL__", "local"),
  grayRelease: {
    enabled: readCompileTimeBoolean("__USER_GRAY_ENABLED__", false),
    allowGuests: readCompileTimeBoolean("__USER_GRAY_ALLOW_GUEST__", false),
    whitelistUserIds: [],
    whitelistMobiles: [],
    fallbackUrl: readCompileTimeString("__USER_GRAY_FALLBACK_URL__", ""),
    compatNotice: "当前新版本正在灰度中，请从旧版本入口继续访问。"
  }
};
let resolvedRuntimeConfig = { ...DEFAULT_RUNTIME_CONFIG };
let runtimeLoadPromise = null;
function mergeGrayRelease(base, extra) {
  return {
    enabled: (extra == null ? void 0 : extra.enabled) ?? base.enabled,
    allowGuests: (extra == null ? void 0 : extra.allowGuests) ?? base.allowGuests,
    whitelistUserIds: Array.isArray(extra == null ? void 0 : extra.whitelistUserIds) ? extra.whitelistUserIds.map(String) : base.whitelistUserIds,
    whitelistMobiles: Array.isArray(extra == null ? void 0 : extra.whitelistMobiles) ? extra.whitelistMobiles.map(String) : base.whitelistMobiles,
    fallbackUrl: (extra == null ? void 0 : extra.fallbackUrl) ?? base.fallbackUrl,
    compatNotice: (extra == null ? void 0 : extra.compatNotice) ?? base.compatNotice
  };
}
function mergeRuntimeConfig(base, extra) {
  return {
    appEnv: (extra == null ? void 0 : extra.appEnv) ?? base.appEnv,
    appVersion: (extra == null ? void 0 : extra.appVersion) ?? base.appVersion,
    apiVersion: (extra == null ? void 0 : extra.apiVersion) ?? base.apiVersion,
    analyticsEnabled: (extra == null ? void 0 : extra.analyticsEnabled) ?? base.analyticsEnabled,
    releaseChannel: (extra == null ? void 0 : extra.releaseChannel) ?? base.releaseChannel,
    grayRelease: mergeGrayRelease(base.grayRelease, extra == null ? void 0 : extra.grayRelease)
  };
}
function readRuntimeConfig() {
  return {
    ...resolvedRuntimeConfig,
    grayRelease: {
      ...resolvedRuntimeConfig.grayRelease,
      whitelistUserIds: [...resolvedRuntimeConfig.grayRelease.whitelistUserIds],
      whitelistMobiles: [...resolvedRuntimeConfig.grayRelease.whitelistMobiles]
    }
  };
}
function applyRuntimeConfig(config) {
  resolvedRuntimeConfig = mergeRuntimeConfig(resolvedRuntimeConfig, config);
  return readRuntimeConfig();
}
async function loadRuntimeConfig() {
  if (runtimeLoadPromise) {
    return runtimeLoadPromise;
  }
  runtimeLoadPromise = (async () => {
    if (typeof fetch !== "function") {
      return readRuntimeConfig();
    }
    try {
      const response = await fetch(`/runtime-config.json?t=${Date.now()}`, {
        headers: {
          Accept: "application/json"
        }
      });
      if (!response.ok) {
        return readRuntimeConfig();
      }
      const payload = await response.json();
      applyRuntimeConfig(payload);
      return readRuntimeConfig();
    } catch {
      return readRuntimeConfig();
    }
  })();
  return runtimeLoadPromise;
}
exports.loadRuntimeConfig = loadRuntimeConfig;
exports.readRuntimeConfig = readRuntimeConfig;
