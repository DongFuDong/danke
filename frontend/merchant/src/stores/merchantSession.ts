import { defineStore } from 'pinia';
import {
  accountApi,
  clearMerchantSession,
  readMerchantSession,
  saveMerchantSession,
  type MerchantContextResource,
  type Store,
} from '@/api';
import { normalizeMerchantContext } from '@/api/compat/merchantContextCompat';
import type { MerchantSession, RoleMenu } from '@/types';
import { buildRoleMenus, splitPermissionCodes } from '@/utils/merchantPermissions';
import { buildRoleSet, resolveMerchantRole, type MerchantRole } from '@/utils/merchantRoles';
import { readStorage, removeStorage, writeStorage } from '@/utils/storage';

const MERCHANT_CONTEXT_STORAGE_KEY = 'supereggshell-merchant-context';
const LEGACY_STORE_ID_KEY = 'store_id';
const LEGACY_FRANCHISEE_DATA_KEY = 'franchiseeData';
const LEGACY_LOGIN_TYPE_KEY = 'login_type';
const LEGACY_CLEANING_KEY = 'cleaning';

interface MerchantSessionState {
  initialized: boolean;
  context: MerchantContextResource | null;
  session: MerchantSession | null;
  menus: RoleMenu[];
  visibleStores: Store[];
  currentStore: Store | null;
}

function emptySession(): MerchantSession {
  return {
    token: '',
    sessionId: '',
    currentRole: 'staff',
    roleSet: ['staff'],
    permissionCodes: [],
    menuPermissions: [],
    actionPermissions: [],
    pagePermissions: [],
    legacyAuthList: [],
    accountName: '',
    phone: '',
  };
}

function stringifyId(value: unknown): string {
  if (typeof value === 'number' && Number.isFinite(value)) {
    return String(value);
  }

  if (typeof value === 'string' && value.trim() !== '') {
    return value;
  }

  return '';
}

function deriveVisibleStores(context: MerchantContextResource | null): Store[] {
  if (!context) {
    return [];
  }

  const deduped = new Map<string, Store>();

  const appendStore = (store: Store | null | undefined) => {
    if (!store) {
      return;
    }

    const key = stringifyId(store.storeId ?? store.store_id ?? store.id);
    if (!key) {
      return;
    }

    deduped.set(key, store);
  };

  const appendStores = (stores: Store[]) => {
    stores.forEach((store) => appendStore(store));
  };

  const membershipVisibleStores =
    context.membership && Array.isArray((context.membership as Record<string, unknown>).visibleStores)
      ? (((context.membership as Record<string, unknown>).visibleStores as unknown[]) as Store[])
      : [];

  appendStores(membershipVisibleStores);

  const memberships = Array.isArray(context.memberships) ? context.memberships : [];
  memberships.forEach((membership) => {
    if (
      membership
      && typeof membership === 'object'
      && Array.isArray((membership as Record<string, unknown>).visibleStores)
    ) {
      appendStores((((membership as Record<string, unknown>).visibleStores as unknown[]) as Store[]));
    }
  });

  appendStore(context.currentStore || context.current_store || null);

  return Array.from(deduped.values());
}

function deriveCurrentStore(context: MerchantContextResource | null, visibleStores: Store[]): Store | null {
  if (!context) {
    return null;
  }

  const persistedSession = readMerchantSession();
  const currentStoreId = stringifyId(
    persistedSession.currentStoreId
    ?? persistedSession.current_store_id
    ?? persistedSession.storeId
    ?? persistedSession.store_id
    ?? context.currentStoreId
    ?? context.current_store_id
    ?? context.currentStore?.storeId
    ?? context.current_store?.store_id,
  );

  return (
    visibleStores.find((item) => stringifyId(item.storeId ?? item.store_id ?? item.id) === currentStoreId) ||
    context.currentStore ||
    context.current_store ||
    visibleStores[0] ||
    null
  );
}

function buildSession(context: MerchantContextResource | null): MerchantSession {
  const sessionToken = readMerchantSession();

  if (!context) {
    return {
      ...emptySession(),
      token: typeof sessionToken.token === 'string' ? sessionToken.token : '',
      sessionId:
        typeof sessionToken.sessionId === 'string'
          ? sessionToken.sessionId
          : typeof sessionToken.session_id === 'string'
            ? sessionToken.session_id
            : '',
    };
  }

  const permissionSummary = context.permissionSummary || {};
  const permissionCodes = Array.isArray(permissionSummary.permissionCodes)
    ? permissionSummary.permissionCodes
    : Array.isArray(permissionSummary.permission_codes)
      ? permissionSummary.permission_codes
      : [];
  const split = splitPermissionCodes(permissionCodes);
  const currentRole = resolveMerchantRole({
    roles: context.account?.roles ?? context.merchantUser?.roles ?? context.merchant_user?.roles,
    membership: context.membership,
    memberships: context.memberships,
    accountType: context.account?.accountType ?? context.account?.account_type ?? context.franchisee?.accountType ?? context.franchisee?.account_type,
    loginType: readStorage<number | string | null>('login_type', null),
    cleaning: readStorage<Record<string, unknown> | null>('cleaning', null),
  });
  const roleSet = buildRoleSet(currentRole, split.permissionCodes);
  return {
    token: typeof sessionToken.token === 'string' ? sessionToken.token : '',
    sessionId:
      typeof sessionToken.sessionId === 'string'
        ? sessionToken.sessionId
        : typeof sessionToken.session_id === 'string'
          ? sessionToken.session_id
          : '',
    currentRole,
    roleSet,
    permissionCodes: split.permissionCodes,
    menuPermissions: split.menuPermissions,
    actionPermissions: split.actionPermissions,
    pagePermissions: split.pagePermissions,
    legacyAuthList: Array.isArray(permissionSummary.authList) ? permissionSummary.authList : [],
    accountName:
      context.account?.displayName ||
      context.account?.display_name ||
      context.account?.nickname ||
      context.account?.name ||
      context.merchantUser?.displayName ||
      context.merchantUser?.display_name ||
      context.merchantUser?.nickname ||
      context.merchantUser?.name ||
      '',
    phone: context.account?.mobile || context.account?.phone || context.merchantUser?.mobile || '',
  };
}

export const useMerchantSessionStore = defineStore('merchant-session', {
  state: (): MerchantSessionState => ({
    initialized: false,
    context: null,
    session: null,
    menus: [],
    visibleStores: [],
    currentStore: null,
  }),
  getters: {
    isLoggedIn: (state) => Boolean(state.session?.token),
    currentRole: (state): MerchantRole => state.session?.currentRole || 'staff',
  },
  actions: {
    hydrate() {
      const storedContext = readStorage<MerchantContextResource | null>(MERCHANT_CONTEXT_STORAGE_KEY, null);
      const legacyFranchiseeData = readStorage<Record<string, unknown> | null>(LEGACY_FRANCHISEE_DATA_KEY, null);
      const context = storedContext
        ? normalizeMerchantContext(storedContext)
        : legacyFranchiseeData
          ? normalizeMerchantContext({
              currentStore: legacyFranchiseeData,
              currentStoreId: legacyFranchiseeData.storeId ?? legacyFranchiseeData.store_id ?? null,
              permissionSummary: {
                auth: legacyFranchiseeData.auth ?? 0,
                authList: legacyFranchiseeData.authList ?? [],
              },
              legacy: {
                franchiseeData: legacyFranchiseeData,
              },
            })
          : null;
      const visibleStores = deriveVisibleStores(context);
      const currentStore = deriveCurrentStore(context, visibleStores);
      const session = buildSession(context);

      this.context = context;
      this.visibleStores = visibleStores;
      this.currentStore = currentStore;
      this.session = session;
      this.menus = buildRoleMenus(session.menuPermissions, session.pagePermissions);
      this.initialized = true;
    },
    applyContext(rawContext: MerchantContextResource | null) {
      const context = rawContext ? normalizeMerchantContext(rawContext) : null;
      const visibleStores = deriveVisibleStores(context);
      const currentStore = deriveCurrentStore(context, visibleStores);
      const session = buildSession(context);

      this.context = context;
      this.visibleStores = visibleStores;
      this.currentStore = currentStore;
      this.session = session;
      this.menus = buildRoleMenus(session.menuPermissions, session.pagePermissions);
      this.initialized = true;

      if (context) {
        writeStorage(MERCHANT_CONTEXT_STORAGE_KEY, context);
        writeStorage(LEGACY_STORE_ID_KEY, stringifyId(currentStore?.storeId ?? currentStore?.store_id ?? currentStore?.id));
        writeStorage(LEGACY_FRANCHISEE_DATA_KEY, context.legacy?.franchiseeData || {});
      }
    },
    async refreshContext() {
      const context = await accountApi.getCurrentContext();
      this.applyContext(context);
      return context;
    },
    setCurrentStore(store: Store | null) {
      this.currentStore = store;
      const currentStoreId = stringifyId(store?.storeId ?? store?.store_id ?? store?.id);
      const sessionToken = readMerchantSession();

      saveMerchantSession({
        ...sessionToken,
        currentStoreId: currentStoreId || null,
        current_store_id: currentStoreId || null,
        storeId: currentStoreId || null,
        store_id: currentStoreId || null,
      });
      writeStorage(LEGACY_STORE_ID_KEY, currentStoreId);

      if (this.context) {
        this.context = normalizeMerchantContext({
          ...this.context,
          currentStore: store || undefined,
          current_store: store || undefined,
          currentStoreId: currentStoreId || null,
          current_store_id: currentStoreId || null,
        });
        writeStorage(MERCHANT_CONTEXT_STORAGE_KEY, this.context);
      }
    },
    logout() {
      clearMerchantSession();
      removeStorage(MERCHANT_CONTEXT_STORAGE_KEY);
      removeStorage(LEGACY_STORE_ID_KEY);
      removeStorage(LEGACY_FRANCHISEE_DATA_KEY);
      removeStorage(LEGACY_LOGIN_TYPE_KEY);
      removeStorage(LEGACY_CLEANING_KEY);
      this.context = null;
      this.session = null;
      this.menus = [];
      this.visibleStores = [];
      this.currentStore = null;
      this.initialized = true;
    },
  },
});
