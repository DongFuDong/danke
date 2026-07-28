const LEGACY_PERMISSION_MAP: Record<string, string[]> = {
  '1': ['merchant.menu.dashboard.stats', 'dashboard.stats.view'],
  '11': ['merchant.menu.marketing.cards', 'marketing.card.view', 'marketing.card.update'],
  '12': ['merchant.menu.marketing.recharge', 'marketing.recharge.view', 'marketing.recharge.update'],
  '20': ['merchant.menu.pricing.rules', 'pricing.rule.view', 'pricing.rule.update'],
  '21': ['merchant.menu.store.config', 'store.view', 'store.update'],
  '22': ['merchant.menu.member.manage', 'member.view', 'member.update'],
  '23': ['member.balance.update'],
  '24': ['merchant.menu.cleaning.manage', 'cleaning.task.view', 'cleaning.task.assign'],
  '25': ['merchant.menu.coach.manage', 'coach.view', 'coach.update'],
  '26': ['merchant.menu.coach.orders', 'coach.order.view', 'coach.order.update'],
  '27': ['merchant.menu.visitor.manage', 'visitor.view', 'visitor.update'],
  '31': ['merchant.menu.room.manage', 'room.view', 'room.update'],
  '32': ['merchant.menu.device.public', 'device.public.view', 'device.public.update'],
  '33': ['merchant.menu.device.video', 'device.video.view', 'device.video.update'],
  '34': ['merchant.menu.device.access', 'device.access.view', 'device.access.update'],
  '35': ['merchant.menu.device.cupboard', 'device.cupboard.view', 'device.cupboard.update'],
  '36': ['merchant.menu.store.taini_notice', 'store.taini_notice.view', 'store.taini_notice.update'],
  '37': ['merchant.menu.device.k500', 'device.k500.view', 'device.k500.update'],
  '38': ['merchant.menu.device.debug', 'device.debug.view', 'device.debug.manage'],
  '41': ['board.open', 'room.open'],
  '42': ['board.video', 'device.video.view'],
  '43': ['board.public-device.operate', 'device.public.operate'],
};

import type { MerchantContextResource, MerchantMenuResource, MerchantPermissionResource } from '../types/merchant';
import type { Store } from '../types/storeRoom';
import { normalizeStore } from './storeRoomCompat';

function isRecord(payload: unknown): payload is Record<string, unknown> {
  return typeof payload === 'object' && payload !== null;
}

function normalizeLegacyCodeList(authList: unknown): string[] {
  if (!Array.isArray(authList)) {
    return [];
  }

  return Array.from(
    new Set(
      authList
        .map((item) => {
          if (item === null || item === undefined) {
            return '';
          }

          return String(item).trim();
        })
        .filter(Boolean),
    ),
  );
}

function readId(value: unknown): string | number | null {
  if (typeof value === 'number' && Number.isFinite(value)) {
    return value;
  }

  if (typeof value === 'string' && value.trim() !== '') {
    return value;
  }

  return null;
}

function collectVisibleStores(record: Record<string, unknown>, currentStore: Store): Store[] {
  const candidates: unknown[] = [];

  const membershipVisibleStores = (record.membership as Record<string, unknown> | undefined)?.visibleStores;
  if (Array.isArray(membershipVisibleStores)) {
    candidates.push(...membershipVisibleStores);
  }

  const memberships = Array.isArray(record.memberships) ? record.memberships : [];
  memberships.forEach((item) => {
    if (isRecord(item) && Array.isArray(item.visibleStores)) {
      candidates.push(...item.visibleStores);
    }
  });

  if (currentStore.id || currentStore.storeId || currentStore.store_id) {
    candidates.push(currentStore);
  }

  const deduped = new Map<string, Store>();
  candidates.forEach((item) => {
    const normalizedStore = normalizeStore(item);
    const key = String(normalizedStore.storeId ?? normalizedStore.store_id ?? normalizedStore.id ?? '').trim();
    if (!key) {
      return;
    }

    deduped.set(key, normalizedStore);
  });

  return Array.from(deduped.values());
}

function extractPermissionCodesFromLegacyAuthList(authList: string[]): string[] {
  const permissionCodes: string[] = [];

  authList.forEach((legacyCode) => {
    const mappedCodes = LEGACY_PERMISSION_MAP[legacyCode] || [];
    mappedCodes.forEach((code) => {
      permissionCodes.push(code);
    });
  });

  return Array.from(new Set(permissionCodes));
}

function normalizePermissionRecord(payload: unknown): MerchantPermissionResource | null {
  if (typeof payload === 'string' && payload.trim() !== '') {
    return {
      code: payload.trim(),
      source: 'legacy-string',
    };
  }

  if (!isRecord(payload)) {
    return null;
  }

  const code = typeof payload.code === 'string' ? payload.code.trim() : '';

  if (!code) {
    return null;
  }

  return {
    ...payload,
    code,
  } as MerchantPermissionResource;
}

function normalizeMenuRecord(payload: unknown): MerchantMenuResource | null {
  if (!isRecord(payload)) {
    return null;
  }

  const key = typeof payload.key === 'string' ? payload.key.trim() : '';

  if (!key) {
    return null;
  }

  return {
    ...payload,
    key,
    title: typeof payload.title === 'string' && payload.title.trim() !== '' ? payload.title : key,
    children: Array.isArray(payload.children)
      ? payload.children.map(normalizeMenuRecord).filter((item): item is MerchantMenuResource => Boolean(item))
      : undefined,
  } as MerchantMenuResource;
}

function buildLegacyFranchiseeData(context: MerchantContextResource, authList: string[]) {
  const currentStore = context.currentStore || context.current_store || null;
  const account = context.account || context.merchantUser || context.merchant_user || {};
  const franchisee = context.franchisee || {};

  return {
    auth: context.permissionSummary?.isSuper || context.permissionSummary?.is_super ? 1 : Number(context.permissionSummary?.auth || 0),
    authList,
    storeId: currentStore?.storeId ?? currentStore?.store_id ?? currentStore?.id ?? null,
    storeName: currentStore?.storeName || currentStore?.store_name || '',
    storeStatus: currentStore?.businessStatus || currentStore?.effectiveStatus || 'OPEN',
    franchiseeId: franchisee.franchiseeId ?? franchisee.franchisee_id ?? franchisee.id ?? null,
    franchiseeName: franchisee.franchiseeName || franchisee.franchisee_name || '',
    accountType: account.accountType ?? account.account_type ?? franchisee.accountType ?? franchisee.account_type ?? null,
    nickname: account.nickname || account.displayName || account.display_name || '',
    phone: account.mobile || account.phone || '',
  };
}

export function normalizeMerchantContext(raw: unknown): MerchantContextResource {
  const record = isRecord(raw) ? raw : {};
  const permissionSummary = isRecord(record.permissionSummary) ? record.permissionSummary : {};
  const currentStore = normalizeStore(record.currentStore ?? record.current_store ?? {});
  const memberships = Array.isArray(record.memberships) ? record.memberships : [];
  const legacyFranchiseeData =
    isRecord(record.legacy) && isRecord((record.legacy as Record<string, unknown>).franchiseeData)
      ? (((record.legacy as Record<string, unknown>).franchiseeData as Record<string, unknown>) as Record<string, unknown>)
      : null;
  const authList = normalizeLegacyCodeList(
    permissionSummary.authList ??
      permissionSummary.auth_list ??
      legacyFranchiseeData?.authList ??
      legacyFranchiseeData?.auth_list ??
      [],
  );
  const explicitPermissionCodes = Array.isArray(permissionSummary.permissionCodes)
    ? (permissionSummary.permissionCodes as string[])
    : Array.isArray(permissionSummary.permission_codes)
      ? (permissionSummary.permission_codes as string[])
      : [];
  const permissionCodes = Array.from(new Set([...explicitPermissionCodes, ...extractPermissionCodesFromLegacyAuthList(authList)]));
  const normalizedPermissions = (
    Array.isArray(permissionSummary.permissions) ? permissionSummary.permissions : permissionCodes
  )
    .map(normalizePermissionRecord)
    .filter((item): item is MerchantPermissionResource => Boolean(item));
  const normalizedMenus = (
    Array.isArray(permissionSummary.menus) ? permissionSummary.menus : []
  )
    .map(normalizeMenuRecord)
    .filter((item): item is MerchantMenuResource => Boolean(item));

  const visibleStores = collectVisibleStores(record, currentStore);
  const normalizedMemberships = memberships.map((item) => {
    if (!isRecord(item)) {
      return item;
    }

    const membershipVisibleStores = Array.isArray(item.visibleStores)
      ? item.visibleStores.map((store) => normalizeStore(store))
      : visibleStores;

    return {
      ...item,
      visibleStores: membershipVisibleStores,
    };
  }) as MerchantContextResource['memberships'];

  const normalized: MerchantContextResource = {
    ...record,
    currentStore,
    current_store: currentStore,
    currentStoreId: readId(record.currentStoreId) ?? readId(record.current_store_id) ?? currentStore.storeId ?? currentStore.store_id ?? null,
    current_store_id: readId(record.current_store_id) ?? readId(record.currentStoreId) ?? currentStore.store_id ?? currentStore.storeId ?? null,
    membership: isRecord(record.membership)
      ? ({
          ...(record.membership as Record<string, unknown>),
          visibleStores,
        } as MerchantContextResource['membership'])
      : undefined,
    memberships: normalizedMemberships,
    permissionSummary: {
      ...permissionSummary,
      auth: Number(permissionSummary.auth ?? legacyFranchiseeData?.auth ?? 0),
      authList,
      permissionCodes,
      permissions: normalizedPermissions,
      menus: normalizedMenus,
    },
    legacy: {
      franchiseeData: legacyFranchiseeData ?? buildLegacyFranchiseeData(record as MerchantContextResource, authList),
    },
  };

  return normalized;
}
