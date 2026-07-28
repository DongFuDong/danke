import { http } from '@/api/http';
import type {
  FranchiseeDetailResponse,
  FranchiseeFinanceSummary,
  FranchiseeListFilter,
  FranchiseeListResponse,
  FranchiseeOperationLogRecord,
  FranchiseeRevenueSharingPayload,
  FranchiseeRevenueSharingResponse,
  FranchiseeStatusChangeResponse,
  FranchiseeStatusPayload,
  FranchiseeStoreSummary,
  FranchiseeUpsertPayload,
} from '@/api/types/franchisee';

function normalizeListPayload(payload: unknown): FranchiseeListResponse {
  if (typeof payload !== 'object' || payload === null) {
    return {
      items: [],
      meta: {},
    };
  }

  const record = payload as Record<string, unknown>;

  return {
    items: Array.isArray(record.items) ? (record.items as FranchiseeListResponse['items']) : [],
    meta: typeof record.meta === 'object' && record.meta !== null
      ? (record.meta as FranchiseeListResponse['meta'])
      : {},
  };
}

function franchiseePath(franchiseeId: number | string, suffix = ''): string {
  const base = `/franchisees/${encodeURIComponent(String(franchiseeId))}`;
  return suffix ? `${base}/${suffix}` : base;
}

export const adminFranchiseeApi = {
  list(params: FranchiseeListFilter = {}) {
    return http
      .get<unknown>('/franchisees', {
        params,
      })
      .then(normalizeListPayload);
  },

  detail(franchiseeId: number | string) {
    return http.get<FranchiseeDetailResponse>(franchiseePath(franchiseeId));
  },

  create(payload: FranchiseeUpsertPayload) {
    return http.post<FranchiseeDetailResponse>('/franchisees', payload);
  },

  update(franchiseeId: number | string, payload: FranchiseeUpsertPayload) {
    return http.put<FranchiseeDetailResponse>(franchiseePath(franchiseeId), payload);
  },

  changeStatus(franchiseeId: number | string, payload: FranchiseeStatusPayload) {
    return http.put<FranchiseeStatusChangeResponse>(franchiseePath(franchiseeId, 'status'), payload);
  },

  listStores(franchiseeId: number | string) {
    return http.get<FranchiseeStoreSummary[]>(franchiseePath(franchiseeId, 'stores'));
  },

  getFinanceSummary(franchiseeId: number | string) {
    return http.get<FranchiseeFinanceSummary>(franchiseePath(franchiseeId, 'finance-summary'));
  },

  getRevenueSharing(franchiseeId: number | string) {
    return http.get<FranchiseeRevenueSharingResponse>(franchiseePath(franchiseeId, 'revenue-sharing'));
  },

  updateRevenueSharing(franchiseeId: number | string, payload: FranchiseeRevenueSharingPayload) {
    return http.put<FranchiseeRevenueSharingResponse>(franchiseePath(franchiseeId, 'revenue-sharing'), payload);
  },

  getOperationLogs(franchiseeId: number | string) {
    return http.get<FranchiseeOperationLogRecord[]>(franchiseePath(franchiseeId, 'operation-logs'));
  },
};

export default adminFranchiseeApi;
