"use strict";
const api_compat_storeRoomCompat = require("./storeRoomCompat.js");
const LEGACY_PERMISSION_MAP = {
  "1": ["merchant.menu.dashboard.stats", "dashboard.stats.view"],
  "11": ["merchant.menu.marketing.cards", "marketing.card.view", "marketing.card.update"],
  "12": ["merchant.menu.marketing.recharge", "marketing.recharge.view", "marketing.recharge.update"],
  "20": ["merchant.menu.pricing.rules", "pricing.rule.view", "pricing.rule.update"],
  "21": ["merchant.menu.store.config", "store.view", "store.update"],
  "22": ["merchant.menu.member.manage", "member.view", "member.update"],
  "23": ["member.balance.update"],
  "24": ["merchant.menu.cleaning.manage", "cleaning.task.view", "cleaning.task.assign"],
  "25": ["merchant.menu.coach.manage", "coach.view", "coach.update"],
  "26": ["merchant.menu.coach.orders", "coach.order.view", "coach.order.update"],
  "27": ["merchant.menu.visitor.manage", "visitor.view", "visitor.update"],
  "31": ["merchant.menu.room.manage", "room.view", "room.update"],
  "32": ["merchant.menu.device.public", "device.public.view", "device.public.update"],
  "33": ["merchant.menu.device.video", "device.video.view", "device.video.update"],
  "34": ["merchant.menu.device.access", "device.access.view", "device.access.update"],
  "35": ["merchant.menu.device.cupboard", "device.cupboard.view", "device.cupboard.update"],
  "36": ["merchant.menu.store.taini_notice", "store.taini_notice.view", "store.taini_notice.update"],
  "37": ["merchant.menu.device.k500", "device.k500.view", "device.k500.update"],
  "38": ["merchant.menu.device.debug", "device.debug.view", "device.debug.manage"],
  "41": ["board.open", "room.open"],
  "42": ["board.video", "device.video.view"],
  "43": ["board.public-device.operate", "device.public.operate"]
};
function isRecord(payload) {
  return typeof payload === "object" && payload !== null;
}
function normalizeLegacyCodeList(authList) {
  if (!Array.isArray(authList)) {
    return [];
  }
  return Array.from(
    new Set(
      authList.map((item) => {
        if (item === null || item === void 0) {
          return "";
        }
        return String(item).trim();
      }).filter(Boolean)
    )
  );
}
function readId(value) {
  if (typeof value === "number" && Number.isFinite(value)) {
    return value;
  }
  if (typeof value === "string" && value.trim() !== "") {
    return value;
  }
  return null;
}
function extractPermissionCodesFromLegacyAuthList(authList) {
  const permissionCodes = [];
  authList.forEach((legacyCode) => {
    const mappedCodes = LEGACY_PERMISSION_MAP[legacyCode] || [];
    mappedCodes.forEach((code) => {
      permissionCodes.push(code);
    });
  });
  return Array.from(new Set(permissionCodes));
}
function normalizePermissionRecord(payload) {
  if (typeof payload === "string" && payload.trim() !== "") {
    return {
      code: payload.trim(),
      source: "legacy-string"
    };
  }
  if (!isRecord(payload)) {
    return null;
  }
  const code = typeof payload.code === "string" ? payload.code.trim() : "";
  if (!code) {
    return null;
  }
  return {
    ...payload,
    code
  };
}
function normalizeMenuRecord(payload) {
  if (!isRecord(payload)) {
    return null;
  }
  const key = typeof payload.key === "string" ? payload.key.trim() : "";
  if (!key) {
    return null;
  }
  return {
    ...payload,
    key,
    title: typeof payload.title === "string" && payload.title.trim() !== "" ? payload.title : key,
    children: Array.isArray(payload.children) ? payload.children.map(normalizeMenuRecord).filter((item) => Boolean(item)) : void 0
  };
}
function buildLegacyFranchiseeData(context, authList) {
  var _a, _b, _c;
  const currentStore = context.currentStore || context.current_store || null;
  const account = context.account || context.merchantUser || context.merchant_user || {};
  const franchisee = context.franchisee || {};
  return {
    auth: ((_a = context.permissionSummary) == null ? void 0 : _a.isSuper) || ((_b = context.permissionSummary) == null ? void 0 : _b.is_super) ? 1 : Number(((_c = context.permissionSummary) == null ? void 0 : _c.auth) || 0),
    authList,
    storeId: (currentStore == null ? void 0 : currentStore.storeId) ?? (currentStore == null ? void 0 : currentStore.store_id) ?? (currentStore == null ? void 0 : currentStore.id) ?? null,
    storeName: (currentStore == null ? void 0 : currentStore.storeName) || (currentStore == null ? void 0 : currentStore.store_name) || "",
    storeStatus: (currentStore == null ? void 0 : currentStore.businessStatus) || (currentStore == null ? void 0 : currentStore.effectiveStatus) || "OPEN",
    franchiseeId: franchisee.franchiseeId ?? franchisee.franchisee_id ?? franchisee.id ?? null,
    franchiseeName: franchisee.franchiseeName || franchisee.franchisee_name || "",
    accountType: account.accountType ?? account.account_type ?? franchisee.accountType ?? franchisee.account_type ?? null,
    nickname: account.nickname || account.displayName || account.display_name || "",
    phone: account.mobile || account.phone || ""
  };
}
function normalizeMerchantContext(raw) {
  var _a;
  const record = isRecord(raw) ? raw : {};
  const permissionSummary = isRecord(record.permissionSummary) ? record.permissionSummary : {};
  const currentStore = api_compat_storeRoomCompat.normalizeStore(record.currentStore ?? record.current_store ?? {});
  const memberships = Array.isArray(record.memberships) ? record.memberships : [];
  const legacyFranchiseeData = isRecord(record.legacy) && isRecord(record.legacy.franchiseeData) ? record.legacy.franchiseeData : null;
  const authList = normalizeLegacyCodeList(
    permissionSummary.authList ?? permissionSummary.auth_list ?? (legacyFranchiseeData == null ? void 0 : legacyFranchiseeData.authList) ?? (legacyFranchiseeData == null ? void 0 : legacyFranchiseeData.auth_list) ?? []
  );
  const explicitPermissionCodes = Array.isArray(permissionSummary.permissionCodes) ? permissionSummary.permissionCodes : Array.isArray(permissionSummary.permission_codes) ? permissionSummary.permission_codes : [];
  const permissionCodes = Array.from(/* @__PURE__ */ new Set([...explicitPermissionCodes, ...extractPermissionCodesFromLegacyAuthList(authList)]));
  const normalizedPermissions = (Array.isArray(permissionSummary.permissions) ? permissionSummary.permissions : permissionCodes).map(normalizePermissionRecord).filter((item) => Boolean(item));
  const normalizedMenus = (Array.isArray(permissionSummary.menus) ? permissionSummary.menus : []).map(normalizeMenuRecord).filter((item) => Boolean(item));
  const visibleStores = Array.isArray((_a = record.membership) == null ? void 0 : _a.visibleStores) ? record.membership.visibleStores.map((item) => api_compat_storeRoomCompat.normalizeStore(item)) : currentStore.id ? [currentStore] : [];
  const normalized = {
    ...record,
    currentStore,
    current_store: currentStore,
    currentStoreId: readId(record.currentStoreId) ?? readId(record.current_store_id) ?? currentStore.storeId ?? currentStore.store_id ?? null,
    current_store_id: readId(record.current_store_id) ?? readId(record.currentStoreId) ?? currentStore.store_id ?? currentStore.storeId ?? null,
    membership: isRecord(record.membership) ? {
      ...record.membership,
      visibleStores
    } : void 0,
    memberships,
    permissionSummary: {
      ...permissionSummary,
      auth: Number(permissionSummary.auth ?? (legacyFranchiseeData == null ? void 0 : legacyFranchiseeData.auth) ?? 0),
      authList,
      permissionCodes,
      permissions: normalizedPermissions,
      menus: normalizedMenus
    },
    legacy: {
      franchiseeData: legacyFranchiseeData ?? buildLegacyFranchiseeData(record, authList)
    }
  };
  return normalized;
}
exports.normalizeMerchantContext = normalizeMerchantContext;
