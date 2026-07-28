"use strict";
function getRuntime() {
  const runtime = globalThis;
  if (runtime.uni) {
    return runtime.uni;
  }
  if (runtime.wx) {
    return {
      navigateTo: runtime.wx.navigateTo,
      redirectTo: runtime.wx.redirectTo,
      switchTab: runtime.wx.switchTab,
      reLaunch: runtime.wx.reLaunch,
      navigateBack: runtime.wx.navigateBack,
      showToast: runtime.wx.showToast,
      showModal: runtime.wx.showModal,
      setClipboardData: runtime.wx.setClipboardData
    };
  }
  return void 0;
}
const TAB_BAR_ROUTES = /* @__PURE__ */ new Set([
  "/pages/home/index",
  "/pages/me/coupons",
  "/pages/order/index",
  "/pages/me/index"
]);
const NAVIGATION_THROTTLE_MS = 420;
let lastNavigationKey = "";
let lastNavigationAt = 0;
function normalizeRoute(url) {
  return url.split("?")[0] || url;
}
function stripQuery(url) {
  return normalizeRoute(url);
}
function shouldIgnoreDuplicatedNavigation(action, url) {
  const now = Date.now();
  const key = `${action}:${url}`;
  if (key === lastNavigationKey && now - lastNavigationAt < NAVIGATION_THROTTLE_MS) {
    return true;
  }
  lastNavigationKey = key;
  lastNavigationAt = now;
  return false;
}
function reportNavigationFail(action, url, result) {
  const message = (result == null ? void 0 : result.errMsg) || "unknown navigation error";
  console.warn(`[user-navigation] ${action} failed: ${url}; ${message}`);
}
function navigateTo(url) {
  var _a;
  const runtime = getRuntime();
  if (!runtime) {
    return;
  }
  if (TAB_BAR_ROUTES.has(normalizeRoute(url))) {
    switchTab(url);
    return;
  }
  if (shouldIgnoreDuplicatedNavigation("navigateTo", url)) {
    return;
  }
  (_a = runtime.navigateTo) == null ? void 0 : _a.call(runtime, {
    url,
    fail: (result) => reportNavigationFail("navigateTo", url, result)
  });
}
function redirectTo(url) {
  var _a, _b;
  if (TAB_BAR_ROUTES.has(normalizeRoute(url))) {
    switchTab(url);
    return;
  }
  if (shouldIgnoreDuplicatedNavigation("redirectTo", url)) {
    return;
  }
  (_b = (_a = getRuntime()) == null ? void 0 : _a.redirectTo) == null ? void 0 : _b.call(_a, {
    url,
    fail: (result) => reportNavigationFail("redirectTo", url, result)
  });
}
function switchTab(url) {
  var _a, _b;
  const tabUrl = stripQuery(url);
  if (shouldIgnoreDuplicatedNavigation("switchTab", tabUrl)) {
    return;
  }
  (_b = (_a = getRuntime()) == null ? void 0 : _a.switchTab) == null ? void 0 : _b.call(_a, {
    url: tabUrl,
    fail: (result) => reportNavigationFail("switchTab", tabUrl, result)
  });
}
function relaunch(url) {
  var _a, _b;
  const route = TAB_BAR_ROUTES.has(normalizeRoute(url)) ? stripQuery(url) : url;
  if (shouldIgnoreDuplicatedNavigation("reLaunch", route)) {
    return;
  }
  (_b = (_a = getRuntime()) == null ? void 0 : _a.reLaunch) == null ? void 0 : _b.call(_a, {
    url: route,
    fail: (result) => reportNavigationFail("reLaunch", route, result)
  });
}
function navigateBack(delta = 1) {
  const runtime = getRuntime();
  if (shouldIgnoreDuplicatedNavigation("navigateBack", String(delta))) {
    return;
  }
  if (runtime == null ? void 0 : runtime.navigateBack) {
    runtime.navigateBack({
      delta,
      fail: (result) => {
        reportNavigationFail("navigateBack", String(delta), result);
        relaunch("/pages/home/index");
      }
    });
    return;
  }
  relaunch("/pages/home/index");
}
function showToast(title, icon = "none") {
  var _a, _b;
  (_b = (_a = getRuntime()) == null ? void 0 : _a.showToast) == null ? void 0 : _b.call(_a, { title, icon });
}
function showModal(options) {
  const runtime = getRuntime();
  if (!(runtime == null ? void 0 : runtime.showModal)) {
    return Promise.resolve(false);
  }
  return new Promise((resolve) => {
    var _a;
    (_a = runtime.showModal) == null ? void 0 : _a.call(runtime, {
      ...options,
      success: (result) => resolve(Boolean(result.confirm))
    });
  });
}
function copyText(data) {
  var _a;
  const runtime = getRuntime();
  if (runtime == null ? void 0 : runtime.setClipboardData) {
    return new Promise((resolve) => {
      var _a2;
      (_a2 = runtime.setClipboardData) == null ? void 0 : _a2.call(runtime, {
        data,
        success: () => resolve(true),
        fail: () => resolve(false)
      });
    });
  }
  if (typeof navigator !== "undefined" && ((_a = navigator.clipboard) == null ? void 0 : _a.writeText)) {
    return navigator.clipboard.writeText(data).then(() => true).catch(() => false);
  }
  return Promise.resolve(false);
}
function openFallbackUrl(url) {
  if (!url) {
    return;
  }
  if (/^https?:\/\//i.test(url) && typeof globalThis.location !== "undefined") {
    globalThis.location.href = url;
    return;
  }
  relaunch(url);
}
exports.copyText = copyText;
exports.navigateBack = navigateBack;
exports.navigateTo = navigateTo;
exports.openFallbackUrl = openFallbackUrl;
exports.redirectTo = redirectTo;
exports.relaunch = relaunch;
exports.showModal = showModal;
exports.showToast = showToast;
exports.switchTab = switchTab;
