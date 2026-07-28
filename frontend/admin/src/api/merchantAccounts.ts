import { http } from '@/api/http';
import type {
  MerchantAccountDetail,
  MerchantAccountFilter,
  MerchantAccountListResponse,
  MerchantAccountUpsertPayload,
  MerchantAccountStatusPayload,
  MerchantPasswordResetPayload,
  MerchantPermissionCatalogItem,
  MerchantPermissionCenterResponse,
  MerchantRoleBindPayload,
  MerchantRoleTemplate,
  MerchantStoreScopePayload,
} from '@/api/types/merchantAccount';

function accountPath(accountId: number | string, suffix = ''): string {
  const base = `/merchant-users/${encodeURIComponent(String(accountId))}`;
  return suffix ? `${base}/${suffix}` : base;
}

function normalizeAccountList(payload: unknown): MerchantAccountListResponse {
  if (typeof payload !== 'object' || payload === null) {
    return {
      items: [],
      meta: {},
    };
  }

  const record = payload as Record<string, unknown>;
  const items = Array.isArray(record.items) ? (record.items as MerchantAccountListResponse['items']) : [];

  return {
    items: items.map((item) => ({
      ...item,
      account:
        item.account ??
        item.identities?.find((identity) => identity.identity_type === 'account')?.identifier ??
        null,
    })),
    meta:
      typeof record.meta === 'object' && record.meta !== null
        ? (record.meta as MerchantAccountListResponse['meta'])
        : {},
  };
}

export const adminMerchantAccountApi = {
  list(params: MerchantAccountFilter = {}) {
    return http
      .get<unknown>('/merchant-users', {
        params,
      })
      .then(normalizeAccountList);
  },

  create(payload: MerchantAccountUpsertPayload) {
    return http.post<MerchantAccountDetail>('/merchant-users', payload);
  },

  detail(accountId: number | string) {
    return http.get<MerchantAccountDetail>(accountPath(accountId));
  },

  update(accountId: number | string, payload: MerchantAccountUpsertPayload) {
    return http.put<MerchantAccountDetail>(accountPath(accountId), payload);
  },

  remove(accountId: number | string, payload: { operator_user_id?: number } = {}) {
    return http.delete<{ merchant_user_id: number }>(accountPath(accountId), {
      data: payload,
    });
  },

  changeStatus(accountId: number | string, payload: MerchantAccountStatusPayload) {
    return http.put<MerchantAccountDetail>(accountPath(accountId, 'status'), payload);
  },

  resetPassword(accountId: number | string, payload: MerchantPasswordResetPayload) {
    return http.post<MerchantAccountDetail>(accountPath(accountId, 'reset-password'), payload);
  },

  bindRoles(accountId: number | string, payload: MerchantRoleBindPayload) {
    return http.put<MerchantAccountDetail>(accountPath(accountId, 'roles'), payload);
  },

  bindStoreScope(accountId: number | string, payload: MerchantStoreScopePayload) {
    return http.put<MerchantAccountDetail>(accountPath(accountId, 'store-scope'), payload);
  },

  permissionCenter(params: Record<string, unknown> = {}) {
    return http.get<MerchantPermissionCenterResponse>('/merchant-permissions', {
      params,
    });
  },

  permissions(params: Record<string, unknown> = {}) {
    return http.get<MerchantPermissionCatalogItem[]>('/merchant-permissions/permissions', {
      params,
    });
  },

  roles(params: Record<string, unknown> = {}) {
    return http.get<MerchantRoleTemplate[]>('/merchant-permissions/roles', {
      params,
    });
  },

  roleDetail(roleId: number | string) {
    return http.get<MerchantRoleTemplate>(`/merchant-permissions/roles/${encodeURIComponent(String(roleId))}`);
  },
};

export default adminMerchantAccountApi;
