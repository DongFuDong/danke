import { http, type RequestOptions } from './http';
import type { ListResponse } from './types/common';

export interface UserContentItem extends Record<string, unknown> {
  id: number;
  content_type: string;
  placement_code: string;
  title: string;
  slug?: string | null;
  summary?: string | null;
  body?: string | null;
  cover_image_url?: string | null;
  link_url?: string | null;
  link_label?: string | null;
  publish_at?: string | null;
  created_at?: string | null;
  tags: string[];
  payload: Record<string, unknown>;
}

export interface UserContentListParams {
  content_type?: string;
  placement_code?: string;
  keyword?: string;
  page?: number;
  page_size?: number;
}

export interface UserContentListResponse extends ListResponse<UserContentItem> {}

export interface UserContentOverview {
  summary: {
    total: number;
    announcement_count: number;
    faq_count: number;
    activity_count: number;
  };
}

function readRecord(payload: unknown): Record<string, unknown> {
  return typeof payload === 'object' && payload !== null ? (payload as Record<string, unknown>) : {};
}

function readString(value: unknown): string | null {
  if (typeof value === 'string' && value.trim() !== '') {
    return value.trim();
  }

  if (typeof value === 'number' && Number.isFinite(value)) {
    return String(value);
  }

  return null;
}

function readStringArray(value: unknown): string[] {
  if (! Array.isArray(value)) {
    return [];
  }

  return value
    .filter((item): item is string => typeof item === 'string' && item.trim() !== '')
    .map((item) => item.trim());
}

function normalizeContentItem(payload: unknown): UserContentItem {
  const record = readRecord(payload);

  return {
    ...record,
    id: Number(record.id || 0),
    content_type: readString(record.content_type) || '',
    placement_code: readString(record.placement_code) || '',
    title: readString(record.title) || '未命名内容',
    slug: readString(record.slug),
    summary: readString(record.summary),
    body: readString(record.body),
    cover_image_url: readString(record.cover_image_url),
    link_url: readString(record.link_url),
    link_label: readString(record.link_label),
    publish_at: readString(record.publish_at),
    created_at: readString(record.created_at),
    tags: readStringArray(record.tags),
    payload: readRecord(record.payload),
  };
}

function normalizeContentList(payload: unknown): UserContentListResponse {
  const record = readRecord(payload);
  const list = Array.isArray(record.items) ? record.items : [];
  const meta = readRecord(record.meta);

  return {
    items: list.map(normalizeContentItem),
    meta: {
      current_page: Number(meta.current_page || 1),
      page_size: Number(meta.page_size || list.length || 0),
      total: Number(meta.total || list.length || 0),
      total_pages: Number(meta.total_pages || (list.length > 0 ? 1 : 0)),
    },
  };
}

function normalizeOverview(payload: unknown): UserContentOverview {
  const record = readRecord(payload);
  const summary = readRecord(record.summary);

  return {
    summary: {
      total: Number(summary.total || 0),
      announcement_count: Number(summary.announcement_count || 0),
      faq_count: Number(summary.faq_count || 0),
      activity_count: Number(summary.activity_count || 0),
    },
  };
}

export const contentApi = {
  overview(options: RequestOptions = {}) {
    return http.get<unknown>('/contents/overview', options).then(normalizeOverview);
  },

  list(params: UserContentListParams = {}, options: RequestOptions = {}) {
    return http
      .get<unknown>('/contents', {
        ...options,
        query: {
          ...params,
          ...options.query,
        },
      })
      .then(normalizeContentList);
  },

  show(contentItemId: string | number, options: RequestOptions = {}) {
    return http.get<unknown>(`/contents/${contentItemId}`, options).then((payload) => {
      const record = readRecord(payload);
      return {
        item: normalizeContentItem(record.item),
      };
    });
  },
};

export default contentApi;
