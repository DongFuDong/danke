import { http } from '@/api/http';
import type {
  AdminOrderActionResponse,
  AdminOrderDetailResponse,
  AdminOrderExportJobPayload,
  AdminOrderExportJobResponse,
  AdminOrderExceptionMarkPayload,
  AdminOrderFilterModel,
  AdminOrderRefundPayload,
  AdminOrderSummary,
  OrderDeviceActionRecord,
  OrderEventRecord,
  OrderListResponse,
  OrderRefundRecord,
  OrderRenewalRecord,
  OrderShareRecord,
} from '@/api/types/order';

function normalizeMeta(payload: Record<string, unknown>): OrderListResponse<AdminOrderSummary>['meta'] {
  const metaSource =
    (typeof payload.meta === 'object' && payload.meta !== null ? payload.meta : null) ||
    (typeof payload.pagination === 'object' && payload.pagination !== null ? payload.pagination : null);

  return metaSource ? { ...(metaSource as Record<string, unknown>) } : {};
}

function normalizeListPayload(payload: unknown): OrderListResponse<AdminOrderSummary> {
  if (Array.isArray(payload)) {
    return {
      items: payload as AdminOrderSummary[],
      meta: {},
    };
  }

  if (typeof payload !== 'object' || payload === null) {
    return {
      items: [],
      meta: {},
    };
  }

  const record = payload as Record<string, unknown>;
  const items = Array.isArray(record.items)
    ? (record.items as AdminOrderSummary[])
    : Array.isArray(record.list)
      ? (record.list as AdminOrderSummary[])
      : Array.isArray(record.data)
        ? (record.data as AdminOrderSummary[])
        : [];

  return {
    items,
    meta: normalizeMeta(record),
  };
}

function normalizeArrayPayload<T>(payload: unknown): T[] {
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

  if (Array.isArray(record.data)) {
    return record.data as T[];
  }

  return [];
}

function normalizeDetailPayload(payload: unknown): AdminOrderDetailResponse {
  if (typeof payload === 'object' && payload !== null) {
    const record = payload as Record<string, unknown>;

    if (typeof record.detail === 'object' && record.detail !== null) {
      return record.detail as AdminOrderDetailResponse;
    }
  }

  return payload as AdminOrderDetailResponse;
}

export const adminOrderApi = {
  list(params: AdminOrderFilterModel = {}) {
    return http
      .get<unknown>('/orders', {
        params,
      })
      .then(normalizeListPayload);
  },

  createExportJob(payload: AdminOrderExportJobPayload = {}) {
    return http.post<AdminOrderExportJobResponse>('/orders/export-jobs', payload);
  },

  detail(orderNo: string) {
    return http
      .get<unknown>(`/orders/${encodeURIComponent(orderNo)}`)
      .then(normalizeDetailPayload);
  },

  renewals(orderNo: string) {
    return http
      .get<unknown>(`/orders/${encodeURIComponent(orderNo)}/renewals`)
      .then(normalizeArrayPayload<OrderRenewalRecord>);
  },

  refunds(orderNo: string) {
    return http
      .get<unknown>(`/orders/${encodeURIComponent(orderNo)}/refund-records`)
      .then(normalizeArrayPayload<OrderRefundRecord>);
  },

  events(orderNo: string) {
    return http
      .get<unknown>(`/orders/${encodeURIComponent(orderNo)}/event-records`)
      .then(normalizeArrayPayload<OrderEventRecord>);
  },

  deviceActions(orderNo: string) {
    return http
      .get<unknown>(`/orders/${encodeURIComponent(orderNo)}/device-actions`)
      .then(normalizeArrayPayload<OrderDeviceActionRecord>);
  },

  shares(orderNo: string) {
    return http
      .get<unknown>(`/orders/${encodeURIComponent(orderNo)}/share-records`)
      .then(normalizeArrayPayload<OrderShareRecord>);
  },

  createRefund(orderNo: string, payload: AdminOrderRefundPayload) {
    return http.post<AdminOrderActionResponse>(`/orders/${encodeURIComponent(orderNo)}/refunds`, payload);
  },

  markException(orderNo: string, payload: AdminOrderExceptionMarkPayload) {
    return http.post<AdminOrderActionResponse>(`/orders/${encodeURIComponent(orderNo)}/exception-marks`, payload);
  },
};

export default adminOrderApi;
