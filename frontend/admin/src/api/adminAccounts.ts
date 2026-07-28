import { http } from '@/api/http';
import type {
  AdminAccountFilter,
  AdminAccountListResponse,
  AdminAccountStatusPayload,
  AdminAccountSummary,
  AdminAccountUpsertPayload,
  AdminPasswordResetPayload,
} from '@/api/types/adminAccount';

function normalizeListPayload(payload: unknown): AdminAccountListResponse {
  if (typeof payload !== 'object' || payload === null) {
    return {
      items: [],
      meta: {},
    };
  }

  const record = payload as Record<string, unknown>;

  return {
    items: Array.isArray(record.items) ? (record.items as AdminAccountSummary[]) : [],
    meta: typeof record.meta === 'object' && record.meta !== null ? (record.meta as AdminAccountListResponse['meta']) : {},
  };
}

function accountPath(accountId: number | string, suffix = ''): string {
  const base = `/system/admin-accounts/${encodeURIComponent(String(accountId))}`;
  return suffix ? `${base}/${suffix}` : base;
}

export const adminAccountApi = {
  list(params: AdminAccountFilter = {}) {
    return http
      .get<unknown>('/system/admin-accounts', {
        params,
      })
      .then(normalizeListPayload);
  },

  detail(accountId: number | string) {
    return http.get<AdminAccountSummary>(accountPath(accountId));
  },

  create(payload: AdminAccountUpsertPayload) {
    return http.post<AdminAccountSummary>('/system/admin-accounts', payload);
  },

  update(accountId: number | string, payload: AdminAccountUpsertPayload) {
    return http.put<AdminAccountSummary>(accountPath(accountId), payload);
  },

  remove(accountId: number | string) {
    return http.delete<{ admin_account_id: number }>(accountPath(accountId));
  },

  changeStatus(accountId: number | string, payload: AdminAccountStatusPayload) {
    return http.put<AdminAccountSummary>(accountPath(accountId, 'status'), payload);
  },

  resetPassword(accountId: number | string, payload: AdminPasswordResetPayload) {
    return http.post<AdminAccountSummary>(accountPath(accountId, 'reset-password'), payload);
  },
};

export default adminAccountApi;
