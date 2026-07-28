"use strict";
function normalizeStringList(payload) {
  if (!Array.isArray(payload)) {
    return [];
  }
  return payload.map((item) => typeof item === "string" ? item.trim() : "").filter((item) => item !== "");
}
function readNumber(...values) {
  for (const value of values) {
    if (typeof value === "number" && Number.isFinite(value)) {
      return value;
    }
    if (typeof value === "string" && value.trim() !== "") {
      const numeric = Number(value);
      if (Number.isFinite(numeric)) {
        return numeric;
      }
    }
  }
  return null;
}
function mapRoleCode(value) {
  const normalized = value.trim().toLowerCase();
  if (["franchisee", "merchant_owner", "owner", "agent", "agent_admin", "agent_manager"].includes(normalized)) {
    return "franchisee";
  }
  if (["manager", "store_manager", "shop_manager"].includes(normalized)) {
    return "manager";
  }
  if (["staff", "employee", "clerk"].includes(normalized)) {
    return "staff";
  }
  if (["cleaner", "cleaning"].includes(normalized)) {
    return "cleaner";
  }
  return null;
}
function mapAccountType(value) {
  if (value === null) {
    return null;
  }
  if (value === 5) {
    return "franchisee";
  }
  if (value === 3) {
    return "manager";
  }
  if (value === 2) {
    return "staff";
  }
  if (value === 4) {
    return "cleaner";
  }
  return null;
}
function mapLoginType(value) {
  if (value === 2) {
    return "cleaner";
  }
  if (value === 1) {
    return "manager";
  }
  return null;
}
function resolveMerchantRole(input) {
  const directRoles = normalizeStringList(input.roles);
  for (const roleCode of directRoles) {
    const mapped = mapRoleCode(roleCode);
    if (mapped) {
      return mapped;
    }
  }
  const membershipRecord = typeof input.membership === "object" && input.membership !== null ? input.membership : Array.isArray(input.memberships) && input.memberships.length > 0 && typeof input.memberships[0] === "object" ? input.memberships[0] : null;
  const positionCode = (membershipRecord == null ? void 0 : membershipRecord.positionCode) ?? (membershipRecord == null ? void 0 : membershipRecord.position_code);
  if (typeof positionCode === "string") {
    const mapped = mapRoleCode(positionCode);
    if (mapped) {
      return mapped;
    }
  }
  const accountTypeRole = mapAccountType(readNumber(input.accountType, input.account_type, membershipRecord == null ? void 0 : membershipRecord.accountType));
  if (accountTypeRole) {
    return accountTypeRole;
  }
  const loginTypeRole = mapLoginType(readNumber(input.loginType, input.login_type));
  if (loginTypeRole) {
    return loginTypeRole;
  }
  if (input.cleaning) {
    return "cleaner";
  }
  return "staff";
}
function buildRoleSet(primaryRole, permissionCodes = []) {
  const roleSet = /* @__PURE__ */ new Set([primaryRole]);
  if (permissionCodes.includes("merchant.super")) {
    roleSet.add("franchisee");
  }
  if (permissionCodes.includes("cleaning.task.view")) {
    roleSet.add("cleaner");
  }
  if (permissionCodes.includes("store.update") || permissionCodes.includes("pricing.rule.update")) {
    roleSet.add("manager");
  }
  return Array.from(roleSet);
}
exports.buildRoleSet = buildRoleSet;
exports.resolveMerchantRole = resolveMerchantRole;
