"use strict";
const common_vendor = require("../common/vendor.js");
require("../stores/index.js");
const stores_merchantSession = require("../stores/merchantSession.js");
function useMerchantRole() {
  const sessionStore = stores_merchantSession.useMerchantSessionStore();
  return {
    currentRole: common_vendor.computed(() => {
      var _a;
      return ((_a = sessionStore.session) == null ? void 0 : _a.currentRole) || "staff";
    }),
    roleSet: common_vendor.computed(() => {
      var _a;
      return ((_a = sessionStore.session) == null ? void 0 : _a.roleSet) || ["staff"];
    })
  };
}
exports.useMerchantRole = useMerchantRole;
