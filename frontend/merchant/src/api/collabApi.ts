import { http, type RequestOptions } from './http';
import type { ListResponse, PaginationMeta } from './types/common';

interface VisitorDetailResponse<T extends Record<string, unknown>> {
  info: T;
  items: T[];
  meta: PaginationMeta;
}

function normalizeListPayload<T extends Record<string, unknown>>(payload: unknown): T[] {
  if (Array.isArray(payload)) {
    return payload as T[];
  }

  if (typeof payload !== 'object' || payload === null) {
    return [];
  }

  const record = payload as Record<string, unknown>;
  if (Array.isArray(record.items)) {
    return record.items as T[];
  }
  if (Array.isArray(record.list)) {
    return record.list as T[];
  }
  if (Array.isArray(record.data)) {
    return record.data as T[];
  }

  return [];
}

function normalizeListResponse<T extends Record<string, unknown>>(payload: unknown): ListResponse<T> {
  if (typeof payload !== 'object' || payload === null) {
    return {
      items: [],
      meta: {},
    };
  }

  const record = payload as Record<string, unknown>;
  const metaRecord = typeof record.meta === 'object' && record.meta !== null
    ? (record.meta as Record<string, unknown>)
    : {};

  return {
    items: normalizeListPayload<T>(payload),
    meta: {
      current_page: typeof metaRecord.current_page === 'number' ? metaRecord.current_page : typeof metaRecord.currentPage === 'number' ? metaRecord.currentPage : undefined,
      page_size: typeof metaRecord.page_size === 'number' ? metaRecord.page_size : typeof metaRecord.pageSize === 'number' ? metaRecord.pageSize : undefined,
      total: typeof metaRecord.total === 'number' ? metaRecord.total : undefined,
      total_pages: typeof metaRecord.total_pages === 'number' ? metaRecord.total_pages : typeof metaRecord.totalPages === 'number' ? metaRecord.totalPages : undefined,
      next_cursor: typeof metaRecord.next_cursor === 'string' ? metaRecord.next_cursor : null,
    } as PaginationMeta,
  };
}

function readNumericField(record: Record<string, unknown>, ...keys: string[]): number | undefined {
  for (const key of keys) {
    const value = record[key];
    if (typeof value === 'number' && Number.isFinite(value)) {
      return value;
    }
  }

  return undefined;
}

function normalizeVisitorDetailResponse<T extends Record<string, unknown>>(
  payload: unknown,
  requestPayload: Record<string, unknown> = {},
): VisitorDetailResponse<T> {
  if (typeof payload !== 'object' || payload === null) {
    return {
      info: {} as T,
      items: [],
      meta: {},
    };
  }

  const record = payload as Record<string, unknown>;
  const metaRecord = typeof record.meta === 'object' && record.meta !== null
    ? (record.meta as Record<string, unknown>)
    : {};
  const requestedPage = Number(requestPayload.page ?? requestPayload.current_page ?? 1) || 1;
  const requestedPageSize = Number(requestPayload.page_size ?? requestPayload.limit ?? 10) || 10;

  return {
    info: normalizeRecord<T>(record.info),
    items: Array.isArray(record.list)
      ? (record.list as T[])
      : normalizeListPayload<T>(payload),
    meta: {
      current_page: readNumericField(metaRecord, 'current_page', 'currentPage') ?? requestedPage,
      page_size: readNumericField(metaRecord, 'page_size', 'pageSize') ?? requestedPageSize,
      total: readNumericField(metaRecord, 'total'),
      total_pages: readNumericField(metaRecord, 'total_pages', 'totalPages'),
      next_cursor: typeof metaRecord.next_cursor === 'string' ? metaRecord.next_cursor : null,
    },
  };
}

function normalizeRecord<T extends Record<string, unknown>>(payload: unknown): T {
  if (typeof payload !== 'object' || payload === null) {
    return {} as T;
  }

  return payload as T;
}

function findByCandidateId<T extends Record<string, unknown>>(items: T[], payload: Record<string, unknown>): T | null {
  const targetId = String(payload.id ?? payload.cleaning_id ?? payload.staff_id ?? payload.visitor_id ?? '');
  if (!targetId) {
    return items[0] || null;
  }

  return items.find((item) => String(item.id ?? item.cleaning_id ?? item.staff_id ?? item.visitor_id ?? '') === targetId) || items[0] || null;
}

export const collabApi = {
  listCleaningStaff(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http
      .get<unknown>('/collab/staff', {
        ...options,
        query: {
          ...(payload as Record<string, string | number | boolean | null | undefined>),
          ...options.query,
        },
      })
      .then((result) => normalizeListPayload<Record<string, unknown>>(result));
  },

  saveCleaningStaff(payload: Record<string, unknown>, options: RequestOptions = {}) {
    const id = String(payload.id ?? payload.cleaning_id ?? payload.staff_id ?? '');
    return http.put<Record<string, unknown>>(`/collab/visitors/${encodeURIComponent(id || '0')}`, payload, options);
  },

  getCleaningStaffDetail(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http
      .get<unknown>('/collab/staff', {
        ...options,
        query: {
          ...(payload as Record<string, string | number | boolean | null | undefined>),
          ...options.query,
        },
      })
      .then((result) => {
        const directRecord = normalizeRecord<Record<string, unknown>>(result);
        if (directRecord.id || directRecord.cleaning_id || directRecord.staff_id) {
          return directRecord;
        }

        const items = normalizeListPayload<Record<string, unknown>>(result);
        return findByCandidateId(items, payload) || {};
      });
  },

  listVisitors(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http
      .get<unknown>('/collab/visitors', {
        ...options,
        query: {
          ...(payload as Record<string, string | number | boolean | null | undefined>),
          ...options.query,
        },
      })
      .then((result) => normalizeListResponse<Record<string, unknown>>(result));
  },

  getVisitorLogs(payload: Record<string, unknown>, options: RequestOptions = {}) {
    const visitorId = String(payload.visitor_id ?? payload.id ?? '');
    return http
      .get<unknown>(`/collab/visitors/${encodeURIComponent(visitorId)}`, {
        ...options,
        query: {
          ...(payload as Record<string, string | number | boolean | null | undefined>),
          ...options.query,
        },
      })
      .then((result) => normalizeListPayload<Record<string, unknown>>(result));
  },

  getVisitorDetail(payload: Record<string, unknown>, options: RequestOptions = {}) {
    const visitorId = String(payload.visitor_id ?? payload.id ?? '');
    return http
      .get<unknown>(`/collab/visitors/${encodeURIComponent(visitorId)}`, {
        ...options,
        query: {
          ...(payload as Record<string, string | number | boolean | null | undefined>),
          ...options.query,
        },
      })
      .then((result) => normalizeVisitorDetailResponse<Record<string, unknown>>(result, payload));
  },

  saveVisitor(payload: Record<string, unknown>, options: RequestOptions = {}) {
    const visitorId = String(payload.visitor_id ?? payload.id ?? '0');
    return http.put<Record<string, unknown>>(`/collab/visitors/${encodeURIComponent(visitorId)}`, payload, options);
  },

  updateVisitorAdmin(payload: Record<string, unknown>, options: RequestOptions = {}) {
    const visitorId = String(payload.visitor_id ?? payload.id ?? '0');
    return http.put<Record<string, unknown>>(`/collab/visitors/${encodeURIComponent(visitorId)}`, payload, options);
  },

  updateVisitorRemark(payload: Record<string, unknown>, options: RequestOptions = {}) {
    const visitorId = String(payload.visitor_id ?? payload.id ?? '0');
    return http.put<Record<string, unknown>>(`/collab/visitors/${encodeURIComponent(visitorId)}`, payload, options);
  },

  getCleaningDetail(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http
      .get<unknown>('/collab/staff', {
        ...options,
        query: {
          ...(payload as Record<string, string | number | boolean | null | undefined>),
          ...options.query,
        },
      })
      .then((result) => {
        const directRecord = normalizeRecord<Record<string, unknown>>(result);
        if (directRecord.id || directRecord.cleaning_id || directRecord.staff_id) {
          return directRecord;
        }

        const items = normalizeListPayload<Record<string, unknown>>(result);
        return findByCandidateId(items, payload) || {};
      });
  },

  getReminderStoreList(options: RequestOptions = {}) {
    return http
      .get<unknown>('/collab/reminders', {
        ...options,
        query: {
          store_id: options.storeId,
          ...options.query,
        },
      })
      .then((result) => normalizeListPayload<Record<string, unknown>>(result));
  },

  updateReminderSetting(payload: Record<string, unknown>, options: RequestOptions = {}) {
    return http.put<Record<string, unknown>>('/collab/reminders', payload, options);
  },
};

export default collabApi;
