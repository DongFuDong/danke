import { defineStore } from 'pinia';
import { clearAdminSession } from '../api/http';
import { getCurrentAdmin, login as loginApi } from '../api/auth';
import {
  DEFAULT_ADMIN_PERMISSION_CODES,
  LEGACY_ADMIN_PERMISSION_ALIASES,
  SEMANTIC_ADMIN_PERMISSION_CODES,
} from '../config/menu';

const SESSION_STORAGE_KEY = 'supereggshell-admin-session';

export interface AdminPermissionSummary {
  permissions: string[];
  menuPermissions: string[];
  pagePermissions: string[];
  actionPermissions: string[];
}

export interface AdminDataScopeSummary {
  level: 'platform' | 'franchisee' | 'store' | string;
  levelLabel: string;
  franchiseeIds: number[];
  storeIds: number[];
}

export interface AdminUser {
  id: number;
  username: string;
  displayName: string;
  roleCode: string;
  roleName: string;
  permissions: string[];
  permissionSummary: AdminPermissionSummary;
  dataScope: AdminDataScopeSummary;
}

interface AuthState {
  token: string;
  user: AdminUser | null;
  hydrated: boolean;
}

interface LoginPayload {
  username: string;
  password: string;
}

interface StoredSession {
  token: string;
  user: AdminUser;
}

interface BackendAdminContext {
  token?: string;
  account?: {
    id?: number;
    username?: string;
    display_name?: string;
    displayName?: string;
  };
  role?: {
    code?: string;
    name?: string;
  };
  permission_summary?: {
    permissions?: string[];
    menu_permissions?: string[];
    page_permissions?: string[];
    action_permissions?: string[];
  };
  data_scope?: {
    level?: string;
    level_label?: string;
    franchisee_ids?: Array<number | string>;
    store_ids?: Array<number | string>;
  };
  user?: AdminUser;
}

function readEnvValue(key: keyof ImportMetaEnv): string {
  const meta = import.meta as ImportMeta & { env?: ImportMetaEnv };
  return typeof meta.env?.[key] === 'string' ? meta.env[key]! : '';
}

function normalizeIds(values: unknown): number[] {
  if (!Array.isArray(values)) {
    return [];
  }

  return Array.from(
    new Set(
      values
        .map((value) => Number(value))
        .filter((value) => Number.isFinite(value) && value > 0),
    ),
  );
}

function unique(values: string[]): string[] {
  return Array.from(new Set(values.map((value) => value.trim()).filter(Boolean)));
}

function expandPermissionAliases(permissions: string[]): string[] {
  const expanded = [...permissions];

  for (const permission of permissions) {
    expanded.push(...(LEGACY_ADMIN_PERMISSION_ALIASES[permission] ?? []));
  }

  return unique(expanded);
}

function splitPermissionSummary(permissions: string[]): AdminPermissionSummary {
  const expandedPermissions = expandPermissionAliases(permissions);

  return {
    permissions: expandedPermissions,
    menuPermissions: expandedPermissions.filter((item) => item.startsWith('menu.')),
    pagePermissions: expandedPermissions.filter((item) => item.startsWith('page.')),
    actionPermissions: expandedPermissions.filter((item) => item.startsWith('action.')),
  };
}

function normalizePermissionSummary(payload?: BackendAdminContext['permission_summary']): AdminPermissionSummary {
  const permissions = unique([
    ...(payload?.permissions ?? []),
    ...(payload?.menu_permissions ?? []),
    ...(payload?.page_permissions ?? []),
    ...(payload?.action_permissions ?? []),
  ]);

  return splitPermissionSummary(permissions);
}

function createDataScope(payload?: BackendAdminContext['data_scope']): AdminDataScopeSummary {
  return {
    level: payload?.level || 'platform',
    levelLabel: payload?.level_label || '全平台',
    franchiseeIds: normalizeIds(payload?.franchisee_ids),
    storeIds: normalizeIds(payload?.store_ids),
  };
}

function createAdminUser(context: BackendAdminContext): AdminUser {
  if (context.user) {
    const summary = context.user.permissionSummary ?? splitPermissionSummary(context.user.permissions ?? []);

    return {
      ...context.user,
      permissions: summary.permissions,
      permissionSummary: summary,
      dataScope: context.user.dataScope ?? createDataScope(),
    };
  }

  const permissionSummary = normalizePermissionSummary(context.permission_summary);
  const account = context.account ?? {};
  const role = context.role ?? {};
  const username = String(account.username ?? '');

  return {
    id: Number(account.id ?? 0),
    username,
    displayName: String(account.display_name ?? account.displayName ?? username ?? '管理员'),
    roleCode: String(role.code ?? 'platform_admin'),
    roleName: String(role.name ?? '后台管理员'),
    permissions: permissionSummary.permissions,
    permissionSummary,
    dataScope: createDataScope(context.data_scope),
  };
}

function saveSession(session: StoredSession): void {
  localStorage.setItem(SESSION_STORAGE_KEY, JSON.stringify(session));
}

function readSession(): StoredSession | null {
  const raw = localStorage.getItem(SESSION_STORAGE_KEY);

  if (!raw) {
    return null;
  }

  try {
    const parsed = JSON.parse(raw) as StoredSession;
    return parsed.token && parsed.user ? parsed : null;
  } catch (error) {
    console.warn('Failed to parse admin session from storage.', error);
    localStorage.removeItem(SESSION_STORAGE_KEY);
    return null;
  }
}

function createMockSession(payload: LoginPayload): StoredSession {
  const normalizedName = payload.username.trim() || 'platform-admin';
  const permissionSummary = splitPermissionSummary(SEMANTIC_ADMIN_PERMISSION_CODES);

  return {
    token: `adminctx.mock.${Date.now()}`,
    user: {
      id: 1,
      username: normalizedName,
      displayName: normalizedName === 'admin' ? '后台管理员' : normalizedName,
      roleCode: 'platform_admin',
      roleName: '后台管理员',
      permissions: permissionSummary.permissions,
      permissionSummary,
      dataScope: createDataScope(),
    },
  };
}

export const useAuthStore = defineStore('auth', {
  state: (): AuthState => ({
    token: '',
    user: null,
    hydrated: false,
  }),
  getters: {
    isAuthenticated: (state) => Boolean(state.token),
    permissionSet: (state) => new Set(state.user?.permissions ?? []),
    menuPermissionSet: (state) => new Set(state.user?.permissionSummary.menuPermissions ?? []),
    pagePermissionSet: (state) => new Set(state.user?.permissionSummary.pagePermissions ?? []),
    actionPermissionSet: (state) => new Set(state.user?.permissionSummary.actionPermissions ?? []),
  },
  actions: {
    hydrate() {
      if (this.hydrated && this.token) {
        return;
      }

      const session = readSession();
      this.hydrated = true;

      if (!session) {
        return;
      }

      this.token = session.token;
      this.user = createAdminUser({
        token: session.token,
        user: session.user,
      });
    },
    hasPermission(permission?: string | string[]) {
      if (!permission) {
        return true;
      }

      const values = Array.isArray(permission) ? permission : [permission];
      const expandedRequired = values.map((item) => LEGACY_ADMIN_PERMISSION_ALIASES[item] ?? [item]);

      return expandedRequired.every((candidates) => candidates.some((item) => this.permissionSet.has(item)));
    },
    hasAnyPermission(permission?: string | string[]) {
      if (!permission) {
        return true;
      }

      const values = Array.isArray(permission) ? permission : [permission];
      return values.some((item) => this.hasPermission(item));
    },
    async refreshCurrentAdmin() {
      if (!this.token) {
        return null;
      }

      const context = await getCurrentAdmin();
      this.user = createAdminUser({
        ...context,
        token: this.token,
      });
      saveSession({
        token: this.token,
        user: this.user,
      });

      return this.user;
    },
    async login(payload: LoginPayload) {
      const authMode = readEnvValue('VITE_ADMIN_AUTH_MODE') || 'api';
      let session: StoredSession;

      if (authMode === 'mock') {
        session = createMockSession(payload);
      } else {
        const result = await loginApi(payload);
        session = {
          token: result.token || '',
          user: createAdminUser(result),
        };
      }

      this.token = session.token;
      this.user = session.user;
      this.hydrated = true;
      saveSession(session);
    },
    logout() {
      this.token = '';
      this.user = null;
      this.hydrated = true;
      clearAdminSession();
    },
    resetToFullAccessMock() {
      const session = createMockSession({
        username: 'admin',
        password: '',
      });
      this.token = session.token;
      this.user = session.user;
      this.hydrated = true;
      saveSession(session);
    },
  },
});

export { DEFAULT_ADMIN_PERMISSION_CODES };
