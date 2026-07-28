"use strict";
const stores_index = require("../stores/index.js");
const utils_navigation = require("./navigation.js");
const utils_runtimeConfig = require("./runtimeConfig.js");
const stores_auth = require("../stores/auth.js");
function includesValue(list, value) {
  return value !== "" && list.includes(value);
}
function isGrayUserAllowed() {
  var _a, _b;
  const config = utils_runtimeConfig.readRuntimeConfig();
  if (!config.grayRelease.enabled) {
    return true;
  }
  const authStore = stores_auth.useAuthStore(stores_index.pinia);
  const userId = String(((_a = authStore.profile) == null ? void 0 : _a.id) ?? "");
  const mobile = String(((_b = authStore.profile) == null ? void 0 : _b.mobile) ?? "");
  if (!authStore.isLoggedIn) {
    return config.grayRelease.allowGuests;
  }
  return includesValue(config.grayRelease.whitelistUserIds, userId) || includesValue(config.grayRelease.whitelistMobiles, mobile);
}
async function applyGrayGuard() {
  const config = utils_runtimeConfig.readRuntimeConfig();
  if (!config.grayRelease.enabled) {
    return true;
  }
  if (isGrayUserAllowed()) {
    return true;
  }
  if (!config.grayRelease.fallbackUrl) {
    utils_navigation.showToast("当前账号暂未开通新版本，请使用旧版本入口。");
    return false;
  }
  const confirmed = await utils_navigation.showModal({
    title: "灰度访问提示",
    content: config.grayRelease.compatNotice,
    showCancel: false,
    confirmText: "前往旧版"
  });
  if (confirmed) {
    utils_navigation.openFallbackUrl(config.grayRelease.fallbackUrl);
  }
  return false;
}
exports.applyGrayGuard = applyGrayGuard;
