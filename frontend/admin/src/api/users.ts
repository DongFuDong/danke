import { http } from '@/api/http';
import type {
  AdminMemberAccessRestriction,
  AdminStoreMemberProfile,
  AdminUserListResponse,
  AdminUserMemberDetailResponse,
  AdminUserMemberListFilter,
} from '@/api/types/userMember';

function normalizeListPayload(payload: unknown): AdminUserListResponse {
  if (typeof payload !== 'object' || payload === null) {
    return { items: [], meta: {} };
  }

  const record = payload as Record<string, unknown>;
  return {
    items: Array.isArray(record.items) ? (record.items as AdminUserListResponse['items']) : [],
    meta: typeof record.meta === 'object' && record.meta !== null ? (record.meta as AdminUserListResponse['meta']) : {},
  };
}

const adminUserMemberApi = {
  list(params: AdminUserMemberListFilter = {}) {
    return http.get<unknown>('/users', { params }).then(normalizeListPayload);
  },

  detail(userId: number) {
    return http.get<AdminUserMemberDetailResponse>(`/users/${userId}`);
  },

  updateStoreProfile(userId: number, storeId: number, payload: Partial<AdminStoreMemberProfile>) {
    return http.put<AdminStoreMemberProfile>(`/users/${userId}/store-profiles/${storeId}`, payload);
  },

  upsertAccessRestriction(userId: number, payload: Partial<AdminMemberAccessRestriction>) {
    return http.post<AdminMemberAccessRestriction>(`/users/${userId}/access-restrictions`, payload);
  },
};

export default adminUserMemberApi;
