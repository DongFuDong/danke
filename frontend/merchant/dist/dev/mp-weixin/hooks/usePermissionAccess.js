"use strict";
const common_vendor = require("../common/vendor.js");
require("../stores/index.js");
const utils_merchantPermissions = require("../utils/merchantPermissions.js");
const stores_merchantSession = require("../stores/merchantSession.js");
function usePermissionAccess() {
  const sessionStore = stores_merchantSession.useMerchantSessionStore();
  return {
    hasMenuPermission: (permissionCode) => {
      var _a;
      return utils_merchantPermissions.hasMenuPermission(((_a = sessionStore.session) == null ? void 0 : _a.menuPermissions) || [], permissionCode);
    },
    hasPagePermission: (permissionCode) => {
      var _a;
      return utils_merchantPermissions.hasPagePermission(((_a = sessionStore.session) == null ? void 0 : _a.pagePermissions) || [], permissionCode);
    },
    hasActionPermission: (permissionCode) => {
      var _a;
      return utils_merchantPermissions.hasActionPermission(((_a = sessionStore.session) == null ? void 0 : _a.actionPermissions) || [], permissionCode);
    },
    menus: common_vendor.computed(() => sessionStore.menus)
  };
}
exports.usePermissionAccess = usePermissionAccess;
