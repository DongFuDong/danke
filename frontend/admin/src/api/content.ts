import { http } from '@/api/http';
import type {
  ContentCenterOverviewResponse,
  ContentDetailResponse,
  ContentListFilter,
  ContentListResponse,
  ContentOperationLogRecord,
  ContentPublishPayload,
  ContentUpsertPayload,
} from '@/api/types/content';

function normalizeListPayload(payload: unknown): ContentListResponse {
  if (typeof payload !== 'object' || payload === null) {
    return {
      items: [],
      meta: {},
      catalog: {
        content_types: [],
        placement_codes: [],
        statuses: [],
        display_scope_types: [],
      },
    };
  }

  const record = payload as Record<string, unknown>;

  return {
    items: Array.isArray(record.items) ? (record.items as ContentListResponse['items']) : [],
    meta: typeof record.meta === 'object' && record.meta !== null
      ? (record.meta as ContentListResponse['meta'])
      : {},
    catalog: typeof record.catalog === 'object' && record.catalog !== null
      ? (record.catalog as ContentListResponse['catalog'])
      : {
          content_types: [],
          placement_codes: [],
          statuses: [],
          display_scope_types: [],
        },
  };
}

function contentPath(contentItemId: number | string, suffix = ''): string {
  const base = `/content/${encodeURIComponent(String(contentItemId))}`;
  return suffix ? `${base}/${suffix}` : base;
}

export const adminContentApi = {
  overview(params: Partial<Pick<ContentListFilter, 'content_type'>> = {}) {
    return http.get<ContentCenterOverviewResponse>('/content/overview', { params });
  },

  list(params: ContentListFilter = {}) {
    return http.get<unknown>('/content', { params }).then(normalizeListPayload);
  },

  detail(contentItemId: number | string) {
    return http.get<ContentDetailResponse>(contentPath(contentItemId));
  },

  create(payload: ContentUpsertPayload) {
    return http.post<ContentDetailResponse>('/content', payload);
  },

  update(contentItemId: number | string, payload: ContentUpsertPayload) {
    return http.put<ContentDetailResponse>(contentPath(contentItemId), payload);
  },

  publish(contentItemId: number | string, payload: ContentPublishPayload) {
    return http.post<ContentDetailResponse>(contentPath(contentItemId, 'publish'), payload);
  },

  operationLogs(contentItemId: number | string) {
    return http.get<ContentOperationLogRecord[]>(contentPath(contentItemId, 'operation-logs'));
  },
};

export default adminContentApi;
