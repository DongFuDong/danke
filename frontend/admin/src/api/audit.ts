import { http } from '@/api/http';
import type {
  AuditExceptionItem,
  AuditExceptionListResponse,
  AuditFilters,
  AuditLogItem,
  AuditLogListResponse,
  AuditOverviewResponse,
} from '@/api/types/audit';

function asRecord(value: unknown): Record<string, unknown> | null {
  return typeof value === 'object' && value !== null ? (value as Record<string, unknown>) : null;
}

function asArray(value: unknown): unknown[] {
  return Array.isArray(value) ? value : [];
}

function toStringValue(value: unknown): string {
  if (typeof value === 'string') {
    return value;
  }

  if (typeof value === 'number' || typeof value === 'boolean') {
    return String(value);
  }

  return '';
}

function toNullableString(value: unknown): string | null {
  const result = toStringValue(value).trim();
  return result === '' ? null : result;
}

function toNullableNumber(value: unknown): number | null {
  if (value === null || value === undefined || value === '') {
    return null;
  }

  const parsed = Number(value);
  return Number.isFinite(parsed) ? parsed : null;
}

function toObject(value: unknown): Record<string, unknown> | null {
  if (typeof value === 'string' && value.trim() !== '') {
    try {
      const parsed = JSON.parse(value) as unknown;
      return asRecord(parsed);
    } catch {
      return null;
    }
  }

  return asRecord(value);
}

function normalizeLogItem(value: unknown): AuditLogItem {
  const record = asRecord(value) ?? {};
  return {
    id: toStringValue(record.id),
    category: toStringValue(record.category),
    category_label: toStringValue(record.category_label || record.category),
    module: toStringValue(record.module),
    module_label: toStringValue(record.module_label || record.module),
    level: toStringValue(record.level || 'info'),
    status: toStringValue(record.status || 'unknown'),
    title: toStringValue(record.title),
    summary: toNullableString(record.summary),
    operator_type: toNullableString(record.operator_type),
    operator_id: toNullableNumber(record.operator_id),
    operator_name: toNullableString(record.operator_name),
    franchisee_id: toNullableNumber(record.franchisee_id),
    franchisee_name: toNullableString(record.franchisee_name),
    store_id: toNullableNumber(record.store_id),
    store_name: toNullableString(record.store_name),
    order_no: toNullableString(record.order_no),
    object_type: toNullableString(record.object_type),
    object_id: toNullableString(record.object_id),
    before_snapshot: toObject(record.before_snapshot),
    after_snapshot: toObject(record.after_snapshot),
    payload: toObject(record.payload),
    occurred_at: toNullableString(record.occurred_at),
  };
}

function normalizeExceptionItem(value: unknown): AuditExceptionItem {
  const record = asRecord(value) ?? {};
  return {
    id: toStringValue(record.id),
    module: toStringValue(record.module),
    module_label: toStringValue(record.module_label || record.module),
    level: toStringValue(record.level || 'warning'),
    status: toStringValue(record.status || 'pending'),
    title: toStringValue(record.title),
    summary: toNullableString(record.summary),
    store_id: toNullableNumber(record.store_id),
    store_name: toNullableString(record.store_name),
    franchisee_id: toNullableNumber(record.franchisee_id),
    franchisee_name: toNullableString(record.franchisee_name),
    order_no: toNullableString(record.order_no),
    occurred_at: toNullableString(record.occurred_at),
    payload: toObject(record.payload),
  };
}

function normalizeOverview(payload: unknown): AuditOverviewResponse {
  const record = asRecord(payload) ?? {};
  return {
    summary_cards: {
      log_total: Number(record.summary_cards && asRecord(record.summary_cards)?.log_total) || 0,
      exception_total: Number(record.summary_cards && asRecord(record.summary_cards)?.exception_total) || 0,
      critical_total: Number(record.summary_cards && asRecord(record.summary_cards)?.critical_total) || 0,
      warning_total: Number(record.summary_cards && asRecord(record.summary_cards)?.warning_total) || 0,
    },
    category_summary: asArray(record.category_summary).map((item) => {
      const row = asRecord(item) ?? {};
      return {
        code: toStringValue(row.code),
        label: toStringValue(row.label || row.code),
        count: Number(row.count) || 0,
      };
    }),
    level_summary: (asRecord(record.level_summary) ?? {}) as Record<string, number>,
    status_summary: (asRecord(record.status_summary) ?? {}) as Record<string, number>,
    scope: asRecord(record.scope) ?? undefined,
    filters: asRecord(record.filters) ?? undefined,
    generated_at: toNullableString(record.generated_at) ?? undefined,
  };
}

function normalizeLogList(payload: unknown): AuditLogListResponse {
  const record = asRecord(payload) ?? {};
  const meta = asRecord(record.meta) ?? {};

  return {
    items: asArray(record.items).map(normalizeLogItem),
    meta: {
      page: Number(meta.page) || 1,
      page_size: Number(meta.page_size) || 20,
      total: Number(meta.total) || 0,
      total_pages: Number(meta.total_pages) || 0,
    },
    filters: asRecord(record.filters) ?? undefined,
  };
}

function normalizeExceptionList(payload: unknown): AuditExceptionListResponse {
  const record = asRecord(payload) ?? {};
  const meta = asRecord(record.meta) ?? {};

  return {
    items: asArray(record.items).map(normalizeExceptionItem),
    meta: {
      total: Number(meta.total) || 0,
    },
    filters: asRecord(record.filters) ?? undefined,
  };
}

export const adminAuditApi = {
  getOverview(params: AuditFilters = {}) {
    return http.get<unknown>('/audit/overview', { params }).then(normalizeOverview);
  },

  listLogs(params: AuditFilters = {}) {
    return http.get<unknown>('/audit/logs', { params }).then(normalizeLogList);
  },

  listExceptions(params: AuditFilters = {}) {
    return http.get<unknown>('/audit/exceptions', { params }).then(normalizeExceptionList);
  },
};

export default adminAuditApi;
