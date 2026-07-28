export type MerchantRole = 'franchisee' | 'manager' | 'staff' | 'cleaner';

export interface MerchantRoleResolutionInput extends Record<string, unknown> {
  roles?: unknown;
  memberships?: unknown;
  membership?: unknown;
  accountType?: unknown;
  account_type?: unknown;
  loginType?: unknown;
  login_type?: unknown;
  cleaning?: unknown;
}

function normalizeStringList(payload: unknown): string[] {
  if (!Array.isArray(payload)) {
    return [];
  }

  return payload
    .map((item) => (typeof item === 'string' ? item.trim() : ''))
    .filter((item) => item !== '');
}

function readNumber(...values: unknown[]): number | null {
  for (const value of values) {
    if (typeof value === 'number' && Number.isFinite(value)) {
      return value;
    }

    if (typeof value === 'string' && value.trim() !== '') {
      const numeric = Number(value);

      if (Number.isFinite(numeric)) {
        return numeric;
      }
    }
  }

  return null;
}

function mapRoleCode(value: string): MerchantRole | null {
  const normalized = value.trim().toLowerCase();

  if (['franchisee', 'merchant_owner', 'owner', 'agent', 'agent_admin', 'agent_manager'].includes(normalized)) {
    return 'franchisee';
  }

  if (['manager', 'store_manager', 'shop_manager'].includes(normalized)) {
    return 'manager';
  }

  if (['staff', 'employee', 'clerk'].includes(normalized)) {
    return 'staff';
  }

  if (['cleaner', 'cleaning'].includes(normalized)) {
    return 'cleaner';
  }

  return null;
}

function mapAccountType(value: number | null): MerchantRole | null {
  if (value === null) {
    return null;
  }

  if (value === 5) {
    return 'franchisee';
  }

  if (value === 3) {
    return 'manager';
  }

  if (value === 2) {
    return 'staff';
  }

  if (value === 4) {
    return 'cleaner';
  }

  return null;
}

function mapLoginType(value: number | null): MerchantRole | null {
  if (value === 2) {
    return 'cleaner';
  }

  if (value === 1) {
    return 'manager';
  }

  return null;
}

export function resolveMerchantRole(input: MerchantRoleResolutionInput): MerchantRole {
  const directRoles = normalizeStringList(input.roles);

  for (const roleCode of directRoles) {
    const mapped = mapRoleCode(roleCode);

    if (mapped) {
      return mapped;
    }
  }

  const membershipRecord =
    typeof input.membership === 'object' && input.membership !== null
      ? (input.membership as Record<string, unknown>)
      : Array.isArray(input.memberships) && input.memberships.length > 0 && typeof input.memberships[0] === 'object'
        ? (input.memberships[0] as Record<string, unknown>)
        : null;

  const positionCode = membershipRecord?.positionCode ?? membershipRecord?.position_code;

  if (typeof positionCode === 'string') {
    const mapped = mapRoleCode(positionCode);

    if (mapped) {
      return mapped;
    }
  }

  const accountTypeRole = mapAccountType(readNumber(input.accountType, input.account_type, membershipRecord?.accountType));

  if (accountTypeRole) {
    return accountTypeRole;
  }

  const loginTypeRole = mapLoginType(readNumber(input.loginType, input.login_type));

  if (loginTypeRole) {
    return loginTypeRole;
  }

  if (input.cleaning) {
    return 'cleaner';
  }

  return 'staff';
}

export function buildRoleSet(primaryRole: MerchantRole, permissionCodes: string[] = []): MerchantRole[] {
  const roleSet = new Set<MerchantRole>([primaryRole]);

  if (permissionCodes.includes('merchant.super')) {
    roleSet.add('franchisee');
  }

  if (permissionCodes.includes('cleaning.task.view')) {
    roleSet.add('cleaner');
  }

  if (permissionCodes.includes('store.update') || permissionCodes.includes('pricing.rule.update')) {
    roleSet.add('manager');
  }

  return Array.from(roleSet);
}
