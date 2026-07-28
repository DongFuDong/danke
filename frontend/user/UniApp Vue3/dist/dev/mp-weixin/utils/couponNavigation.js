"use strict";
const utils_appRoutes = require("./appRoutes.js");
const utils_navigation = require("./navigation.js");
const utils_storage = require("./storage.js");
const COUPON_TAB_STORAGE_KEY = "supereggshell-user-coupon-tab";
function openCouponTab(tab) {
  utils_storage.writeStorage(COUPON_TAB_STORAGE_KEY, tab);
  utils_navigation.navigateTo(`${utils_appRoutes.USER_APP_ROUTES.meCoupons}?tab=${encodeURIComponent(tab)}`);
}
exports.COUPON_TAB_STORAGE_KEY = COUPON_TAB_STORAGE_KEY;
exports.openCouponTab = openCouponTab;
