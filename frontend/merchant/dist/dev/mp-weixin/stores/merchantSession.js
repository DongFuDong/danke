"use strict";
const common_vendor = require("../common/vendor.js");
const api_http = require("../api/http.js");
const api_accountApi = require("../api/accountApi.js");
const api_compat_merchantContextCompat = require("../api/compat/merchantContextCompat.js");
const utils_merchantPermissions = require("../utils/merchantPermissions.js");
const utils_merchantRoles = require("../utils/merchantRoles.js");
const utils_storage = require("../utils/storage.js");
const MERCHANT_CONTEXT_STORAGE_KEY = "supereggshell-merchant-context";
const LEGACY_STORE_ID_KEY = "store_id";
const LEGACY_FRANCHISEE_DATA_KEY = "franchiseeData";
const LEGACY_LOGIN_TYPE_KEY = "login_type";
const LEGACY_CLEANING_KEY = "cleaning";
function emptySession() {
  return {
    token: "",
    sessionId: "",
    currentRole: "staff",
    roleSet: ["staff"],
    permissionCodes: [],
    menuPermissions: [],
    actionPermissions: [],
    pagePermissions: [],
    legacyAuthList: [],
    accountName: "",
    phone: ""
  };
}
function stringifyId(value) {
  if (typeof value === "number" && Number.isFinite(value)) {
    return String(value);
  }
  if (typeof value === "string" && value.trim() !== "") {
    return value;
  }
  return "";
}
function deriveVisibleStores(context) {
  var _a, _b;
  if (!context) {
    return [];
  }
  const membershipVisibleStores = context.membership && Array.isArray(context.membership.visibleStores) ? context.membership.visibleStores : [];
  if (membershipVisibleStores.length > 0) {
    return membershipVisibleStores;
  }
  if (((_a = context.currentStore) == null ? void 0 : _a.id) || ((_b = context.current_store) == null ? void 0 : _b.id)) {
    return [context.currentStore || context.current_store];
  }
  return [];
}
function deriveCurrentStore(context, visibleStores) {
  var _a, _b;
  if (!context) {
    return null;
  }
  const currentStoreId = stringifyId(context.currentStoreId ?? context.current_store_id ?? ((_a = context.currentStore) == null ? void 0 : _a.storeId) ?? ((_b = context.current_store) == null ? void 0 : _b.store_id));
  return visibleStores.find((item) => stringifyId(item.storeId ?? item.store_id ?? item.id) === currentStoreId) || context.currentStore || context.current_store || visibleStores[0] || null;
}
function buildSession(context) {
  var _a, _b, _c, _d, _e, _f, _g, _h, _i, _j, _k, _l, _m, _n, _o, _p, _q, _r;
  const sessionToken = api_http.readMerchantSession();
  if (!context) {
    return {
      ...emptySession(),
      token: typeof sessionToken.token === "string" ? sessionToken.token : "",
      sessionId: typeof sessionToken.sessionId === "string" ? sessionToken.sessionId : typeof sessionToken.session_id === "string" ? sessionToken.session_id : ""
    };
  }
  const permissionSummary = context.permissionSummary || {};
  const permissionCodes = Array.isArray(permissionSummary.permissionCodes) ? permissionSummary.permissionCodes : Array.isArray(permissionSummary.permission_codes) ? permissionSummary.permission_codes : [];
  const split = utils_merchantPermissions.splitPermissionCodes(permissionCodes);
  const currentRole = utils_merchantRoles.resolveMerchantRole({
    roles: ((_a = context.account) == null ? void 0 : _a.roles) ?? ((_b = context.merchantUser) == null ? void 0 : _b.roles) ?? ((_c = context.merchant_user) == null ? void 0 : _c.roles),
    membership: context.membership,
    memberships: context.memberships,
    accountType: ((_d = context.account) == null ? void 0 : _d.accountType) ?? ((_e = context.account) == null ? void 0 : _e.account_type) ?? ((_f = context.franchisee) == null ? void 0 : _f.accountType) ?? ((_g = context.franchisee) == null ? void 0 : _g.account_type),
    loginType: utils_storage.readStorage("login_type", null),
    cleaning: utils_storage.readStorage("cleaning", null)
  });
  const roleSet = utils_merchantRoles.buildRoleSet(currentRole, split.permissionCodes);
  return {
    token: typeof sessionToken.token === "string" ? sessionToken.token : "",
    sessionId: typeof sessionToken.sessionId === "string" ? sessionToken.sessionId : typeof sessionToken.session_id === "string" ? sessionToken.session_id : "",
    currentRole,
    roleSet,
    permissionCodes: split.permissionCodes,
    menuPermissions: split.menuPermissions,
    actionPermissions: split.actionPermissions,
    pagePermissions: split.pagePermissions,
    legacyAuthList: Array.isArray(permissionSummary.authList) ? permissionSummary.authList : [],
    accountName: ((_h = context.account) == null ? void 0 : _h.displayName) || ((_i = context.account) == null ? void 0 : _i.display_name) || ((_j = context.account) == null ? void 0 : _j.nickname) || ((_k = context.account) == null ? void 0 : _k.name) || ((_l = context.merchantUser) == null ? void 0 : _l.displayName) || ((_m = context.merchantUser) == null ? void 0 : _m.display_name) || ((_n = context.merchantUser) == null ? void 0 : _n.nickname) || ((_o = context.merchantUser) == null ? void 0 : _o.name) || "",
    phone: ((_p = context.account) == null ? void 0 : _p.mobile) || ((_q = context.account) == null ? void 0 : _q.phone) || ((_r = context.merchantUser) == null ? void 0 : _r.mobile) || ""
  };
}
const useMerchantSessionStore = common_vendor.defineStore("merchant-session", {
  state: () => ({
    initialized: false,
    context: null,
    session: null,
    menus: [],
    visibleStores: [],
    currentStore: null
  }),
  getters: {
    isLoggedIn: (state) => {
      var _a;
      return Boolean((_a = state.session) == null ? void 0 : _a.token);
    },
    currentRole: (state) => {
      var _a;
      return ((_a = state.session) == null ? void 0 : _a.currentRole) || "staff";
    }
  },
  actions: {
    hydrate() {
      const storedContext = utils_storage.readStorage(MERCHANT_CONTEXT_STORAGE_KEY, null);
      const legacyFranchiseeData = utils_storage.readStorage(LEGACY_FRANCHISEE_DATA_KEY, null);
      const context = storedContext ? api_compat_merchantContextCompat.normalizeMerchantContext(storedContext) : legacyFranchiseeData ? api_compat_merchantContextCompat.normalizeMerchantContext({
        currentStore: legacyFranchiseeData,
        currentStoreId: legacyFranchiseeData.storeId ?? legacyFranchiseeData.store_id ?? null,
        permissionSummary: {
          auth: legacyFranchiseeData.auth ?? 0,
          authList: legacyFranchiseeData.authList ?? []
        },
        legacy: {
          franchiseeData: legacyFranchiseeData
        }
      }) : null;
      const visibleStores = deriveVisibleStores(context);
      const currentStore = deriveCurrentStore(context, visibleStores);
      const session = buildSession(context);
      this.context = context;
      this.visibleStores = visibleStores;
      this.currentStore = currentStore;
      this.session = session;
      this.menus = utils_merchantPermissions.buildRoleMenus(session.menuPermissions, session.pagePermissions);
      this.initialized = true;
    },
    applyContext(rawContext) {
      var _a;
      const context = rawContext ? api_compat_merchantContextCompat.normalizeMerchantContext(rawContext) : null;
      const visibleStores = deriveVisibleStores(context);
      const currentStore = deriveCurrentStore(context, visibleStores);
      const session = buildSession(context);
      this.context = context;
      this.visibleStores = visibleStores;
      this.currentStore = currentStore;
      this.session = session;
      this.menus = utils_merchantPermissions.buildRoleMenus(session.menuPermissions, session.pagePermissions);
      this.initialized = true;
      if (context) {
        utils_storage.writeStorage(MERCHANT_CONTEXT_STORAGE_KEY, context);
        utils_storage.writeStorage(LEGACY_STORE_ID_KEY, stringifyId((currentStore == null ? void 0 : currentStore.storeId) ?? (currentStore == null ? void 0 : currentStore.store_id) ?? (currentStore == null ? void 0 : currentStore.id)));
        utils_storage.writeStorage(LEGACY_FRANCHISEE_DATA_KEY, ((_a = context.legacy) == null ? void 0 : _a.franchiseeData) || {});
      }
    },
    async refreshContext() {
      const context = await api_accountApi.accountApi.getCurrentContext();
      this.applyContext(context);
      return context;
    },
    setCurrentStore(store) {
      this.currentStore = store;
      const currentStoreId = stringifyId((store == null ? void 0 : store.storeId) ?? (store == null ? void 0 : store.store_id) ?? (store == null ? void 0 : store.id));
      const sessionToken = api_http.readMerchantSession();
      api_http.saveMerchantSession({
        ...sessionToken,
        currentStoreId: currentStoreId || null,
        current_store_id: currentStoreId || null,
        storeId: currentStoreId || null,
        store_id: currentStoreId || null
      });
      utils_storage.writeStorage(LEGACY_STORE_ID_KEY, currentStoreId);
      if (this.context) {
        this.context = api_compat_merchantContextCompat.normalizeMerchantContext({
          ...this.context,
          currentStore: store || void 0,
          current_store: store || void 0,
          currentStoreId: currentStoreId || null,
          current_store_id: currentStoreId || null
        });
        utils_storage.writeStorage(MERCHANT_CONTEXT_STORAGE_KEY, this.context);
      }
    },
    logout() {
      api_http.clearMerchantSession();
      utils_storage.removeStorage(MERCHANT_CONTEXT_STORAGE_KEY);
      utils_storage.removeStorage(LEGACY_STORE_ID_KEY);
      utils_storage.removeStorage(LEGACY_FRANCHISEE_DATA_KEY);
      utils_storage.removeStorage(LEGACY_LOGIN_TYPE_KEY);
      utils_storage.removeStorage(LEGACY_CLEANING_KEY);
      this.context = null;
      this.session = null;
      this.menus = [];
      this.visibleStores = [];
      this.currentStore = null;
      this.initialized = true;
    }
  }
});
exports.useMerchantSessionStore = useMerchantSessionStore;
