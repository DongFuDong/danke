import { http, type RequestOptions } from './http';
import type { UserMessageListResponse, UserMessageRecord, UserUnreadMessageSummary } from './types/message';

export interface UserMessageListParams {
  page?: number;
  page_size?: number;
  limit?: number;
}

function readRecord(payload: unknown): Record<string, unknown> {
  return typeof payload === 'object' && payload !== null ? (payload as Record<string, unknown>) : {};
}

function readString(...values: unknown[]): string {
  for (const value of values) {
    if (typeof value === 'string' && value.trim() !== '') {
      return value.trim();
    }

    if (typeof value === 'number' && Number.isFinite(value)) {
      return String(value);
    }
  }

  return '';
}

function readNumber(...values: unknown[]): number {
  for (const value of values) {
    if (typeof value === 'number' && Number.isFinite(value)) {
      return value;
    }

    if (typeof value === 'string' && value.trim() !== '') {
      const parsed = Number(value);
      if (Number.isFinite(parsed)) {
        return parsed;
      }
    }
  }

  return 0;
}

function formatDateTime(value: string): string {
  return value.replace('T', ' ').replace(/\.\d+Z?$/, '').replace(/Z$/, '').slice(0, 16);
}

function normalizeMessageRecord(payload: unknown): UserMessageRecord {
  const record = readRecord(payload);
  const createdAt = readString(record.create_time_str, record.created_at, record.create_time, record.createdAt);

  return {
    ...record,
    id: readString(record.id),
    title: readString(record.title, '系统消息'),
    content: readString(record.content, record.message, '暂无内容'),
    isRead: readNumber(record.is_read, record.isRead) === 1,
    is_read: readNumber(record.is_read, record.isRead),
    createdAt: createdAt || null,
    created_at: createdAt || null,
    createdAtText: createdAt ? formatDateTime(createdAt) : null,
    created_at_text: createdAt ? formatDateTime(createdAt) : null,
  };
}

function normalizeMessageList(payload: unknown): UserMessageListResponse {
  if (Array.isArray(payload)) {
    return {
      items: payload.map(normalizeMessageRecord),
      meta: {},
    };
  }

  const record = readRecord(payload);
  const list = Array.isArray(record.items)
    ? record.items
    : Array.isArray(record.list)
      ? record.list
      : Array.isArray(record.data)
        ? record.data
        : [];

  return {
    items: list.map(normalizeMessageRecord),
    meta: {
      current_page: readNumber(record.current_page, readRecord(record.meta).current_page, 1),
      page_size: readNumber(record.page_size, readRecord(record.meta).page_size, record.limit, 10),
      total: readNumber(record.total, readRecord(record.meta).total, list.length),
      total_pages: readNumber(record.total_pages, readRecord(record.meta).total_pages, list.length > 0 ? 1 : 0),
    },
  };
}

function normalizeUnreadSummary(payload: unknown): UserUnreadMessageSummary {
  const record = readRecord(payload);
  const unreadCount = readNumber(record.unread_count, record.unreadCount, record.count, record.num);

  return {
    ...record,
    unreadCount,
    unread_count: unreadCount,
  };
}

export const messageApi = {
  list(params: UserMessageListParams = {}, options: RequestOptions = {}) {
    return http
      .get<unknown>('/message', {
        ...options,
        query: {
          ...params,
          ...options.query,
        },
      })
      .then(normalizeMessageList);
  },

  markRead(id: string | number, options: RequestOptions = {}) {
    return http.post<unknown>('/read', { id }, options);
  },

  clearAll(options: RequestOptions = {}) {
    return http.post<unknown>('/clearMessage', {}, options);
  },

  unreadSummary(options: RequestOptions = {}) {
    return http.get<unknown>('/noRead', options).then(normalizeUnreadSummary);
  },
};

export default messageApi;
