import { http } from '@/api/http';
import type {
  SystemConfigGroupResponse,
  SystemConfigOverviewResponse,
  SystemConfigUpdatePayload,
} from '@/api/types/systemConfig';

function groupPath(groupCode: string): string {
  return `/system-config/groups/${encodeURIComponent(groupCode)}`;
}

export const adminSystemConfigApi = {
  overview() {
    return http.get<SystemConfigOverviewResponse>('/system-config/overview');
  },

  group(groupCode: string) {
    return http.get<SystemConfigGroupResponse>(groupPath(groupCode));
  },

  updateGroup(groupCode: string, payload: SystemConfigUpdatePayload) {
    return http.put<SystemConfigGroupResponse>(groupPath(groupCode), payload);
  },
};

export default adminSystemConfigApi;
