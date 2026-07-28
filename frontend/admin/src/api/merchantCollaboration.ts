import { http } from '@/api/http';
import type {
  MerchantCleanerSummary,
  MerchantCleaningTask,
  MerchantCollabListResponse,
  MerchantCollaborationOverview,
  MerchantIssueCreatePayload,
  MerchantIssueFollowUpPayload,
  MerchantIssueResolvePayload,
  MerchantIssueTicket,
  MerchantRecoveryFlow,
} from '@/api/types/merchantCollaboration';

function normalizeListPayload<T>(payload: unknown): MerchantCollabListResponse<T> {
  if (typeof payload !== 'object' || payload === null) {
    return { items: [], meta: {} };
  }

  const record = payload as Record<string, unknown>;

  return {
    items: Array.isArray(record.items) ? (record.items as T[]) : [],
    meta: typeof record.meta === 'object' && record.meta !== null ? (record.meta as MerchantCollabListResponse<T>['meta']) : {},
  };
}

export const adminMerchantCollaborationApi = {
  overview(params: Record<string, unknown> = {}) {
    return http.get<MerchantCollaborationOverview>('/merchant-collaboration/overview', { params });
  },

  cleaners(params: Record<string, unknown> = {}) {
    return http.get<unknown>('/merchant-collaboration/cleaners', { params }).then(normalizeListPayload<MerchantCleanerSummary>);
  },

  cleaningTasks(params: Record<string, unknown> = {}) {
    return http.get<unknown>('/merchant-collaboration/cleaning-tasks', { params }).then(normalizeListPayload<MerchantCleaningTask>);
  },

  recoveryFlows(params: Record<string, unknown> = {}) {
    return http.get<unknown>('/merchant-collaboration/recovery-flows', { params }).then(normalizeListPayload<MerchantRecoveryFlow>);
  },

  issues(params: Record<string, unknown> = {}) {
    return http.get<unknown>('/merchant-collaboration/issues', { params }).then(normalizeListPayload<MerchantIssueTicket>);
  },

  createIssue(payload: MerchantIssueCreatePayload) {
    return http.post<MerchantIssueTicket>('/merchant-collaboration/issues', payload);
  },

  followUpIssue(ticketNo: string, payload: MerchantIssueFollowUpPayload) {
    return http.post<MerchantIssueTicket>(`/merchant-collaboration/issues/${encodeURIComponent(ticketNo)}/follow-up`, payload);
  },

  resolveIssue(ticketNo: string, payload: MerchantIssueResolvePayload) {
    return http.post<MerchantIssueTicket>(`/merchant-collaboration/issues/${encodeURIComponent(ticketNo)}/resolve`, payload);
  },
};

export default adminMerchantCollaborationApi;
