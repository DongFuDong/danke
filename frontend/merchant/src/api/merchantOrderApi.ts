import { attachLegacyMerchantOrderCompat, type CompatibleMerchantOrder } from './compat/orderCompat';
import { http, type RequestOptions } from './http';
import type {
  MerchantOrderFilterModel,
  OrderDetailResource,
  OrderEventRecord,
  OrderRefundRecord,
  OrderRenewalRecord,
  OrderShareRecord,
  OrderSummaryResource,
  PaginationMeta,
} from './types/order';

export interface MerchantOrderResource extends OrderSummaryResource {}

export interface MerchantManualStartPayload extends Record<string, unknown> {
  room_id: string | number;
  member_id?: string | number;
  channel?: string;
  payer_mode?: string;
  duration_minutes?: number;
  remark?: string;
}

export interface MerchantOrderActionPayload extends Record<string, unknown> {}

export interface MerchantPaymentIntentPayload extends Record<string, unknown> {
  scene: string;
  resource_type: 'order' | 'order_renewal' | string;
  resource_no: string;
  channel?: string;
  payer_mode?: string;
  allowed_channels?: string[];
  amount?: string;
  remark?: string;
}

export interface MerchantOrderListResponse {
  items: Array<CompatibleMerchantOrder<MerchantOrderResource>>;
  meta: PaginationMeta;
}

export interface MerchantOrderActionResponse extends Record<string, unknown> {
  order?: CompatibleMerchantOrder<MerchantOrderResource>;
  payment_intent?: Record<string, unknown> | null;
}

export interface MerchantOrderDetailOptions extends RequestOptions {
  legacyCompat?: boolean;
}

function normalizeMeta(payload: Record<string, unknown>): PaginationMeta {
  const metaSource =
    (typeof payload.meta === 'object' && payload.meta !== null ? payload.meta : null) ||
    (typeof payload.pagination === 'object' && payload.pagination !== null ? payload.pagination : null);

  if (!metaSource) {
    return {};
  }

  return { ...(metaSource as PaginationMeta) };
}

function normalizeOrder(resource: MerchantOrderResource): CompatibleMerchantOrder<MerchantOrderResource> {
  return attachLegacyMerchantOrderCompat(resource);
}

function normalizeDetailPayload(payload: unknown): OrderDetailResource {
  if (typeof payload !== 'object' || payload === null) {
    return {
      order_no: '',
      status: '',
      basic_info: {},
      amount_info: {},
      status_timeline: [],
      renewal_records: [],
      refund_records: [],
      event_records: [],
      device_actions: [],
      share_visitors: [],
    };
  }

  const record = payload as Record<string, unknown>;
  const detailSource =
    (typeof record.detail === 'object' && record.detail !== null ? record.detail : null) ||
    (typeof record.detail_model === 'object' && record.detail_model !== null ? record.detail_model : null);

  return (detailSource || record) as OrderDetailResource;
}

function normalizeRecordList<T>(payload: unknown): T[] {
  if (Array.isArray(payload)) {
    return payload as T[];
  }

  if (typeof payload !== 'object' || payload === null) {
    return [];
  }

  const record = payload as Record<string, unknown>;
  const itemsSource = Array.isArray(record.items)
    ? record.items
    : Array.isArray(record.list)
      ? record.list
      : Array.isArray(record.data)
        ? record.data
        : [];

  return itemsSource as T[];
}

function normalizeListPayload(payload: unknown): MerchantOrderListResponse {
  if (Array.isArray(payload)) {
    return {
      items: payload.map((item) => normalizeOrder(item as MerchantOrderResource)),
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
  const itemsSource = Array.isArray(record.items)
    ? record.items
    : Array.isArray(record.list)
      ? record.list
      : Array.isArray(record.data)
        ? record.data
        : [];

  return {
    items: itemsSource.map((item) => normalizeOrder(item as MerchantOrderResource)),
    meta: normalizeMeta(record),
  };
}

function normalizeActionPayload(payload: unknown): MerchantOrderActionResponse {
  if (typeof payload !== 'object' || payload === null) {
    return {};
  }

  const record = payload as Record<string, unknown>;
  const normalized: MerchantOrderActionResponse = {
    ...record,
  };

  if (typeof record.order === 'object' && record.order !== null) {
    normalized.order = normalizeOrder(record.order as MerchantOrderResource);
  }

  return normalized;
}

export const merchantOrderApi = {
  list(params: MerchantOrderFilterModel = {}, options: RequestOptions = {}) {
    return http
      .get<unknown>('/orders', {
        ...options,
        query: {
          ...params,
          ...options.query,
        },
      })
      .then(normalizeListPayload);
  },

  detail(orderNo: string, options: MerchantOrderDetailOptions = {}) {
    return http
      .get<unknown>(`/orders/${encodeURIComponent(orderNo)}`, {
        ...options,
        query: {
          ...options.query,
          ...(options.legacyCompat ? { compat: 'legacy_order_v1' } : {}),
        },
      })
      .then(normalizeDetailPayload);
  },

  listRenewalRecords(orderNo: string, options: RequestOptions = {}) {
    return http
      .get<unknown>(`/orders/${encodeURIComponent(orderNo)}/renewals`, options)
      .then((payload) => normalizeRecordList<OrderRenewalRecord>(payload));
  },

  listRefundRecords(orderNo: string, options: RequestOptions = {}) {
    return http
      .get<unknown>(`/orders/${encodeURIComponent(orderNo)}/refund-records`, options)
      .then((payload) => normalizeRecordList<OrderRefundRecord>(payload));
  },

  listEventRecords(orderNo: string, options: RequestOptions = {}) {
    return http
      .get<unknown>(`/orders/${encodeURIComponent(orderNo)}/event-records`, options)
      .then((payload) => normalizeRecordList<OrderEventRecord>(payload));
  },

  listShareRecords(orderNo: string, options: RequestOptions = {}) {
    return http
      .get<unknown>(`/orders/${encodeURIComponent(orderNo)}/share-records`, options)
      .then((payload) => normalizeRecordList<OrderShareRecord>(payload));
  },

  manualStart(payload: MerchantManualStartPayload, options: RequestOptions = {}) {
    return http.post<unknown>('/orders/manual-start', payload, options).then(normalizeActionPayload);
  },

  pay(payload: MerchantPaymentIntentPayload, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/payments', payload, options);
  },

  renew(orderNo: string, payload: MerchantOrderActionPayload, options: RequestOptions = {}) {
    return http
      .post<unknown>(`/orders/${encodeURIComponent(orderNo)}/renewals`, payload, options)
      .then(normalizeActionPayload);
  },

  finish(orderNo: string, payload: MerchantOrderActionPayload = {}, options: RequestOptions = {}) {
    return http
      .post<unknown>(`/orders/${encodeURIComponent(orderNo)}/finish`, payload, options)
      .then(normalizeActionPayload);
  },

  refund(orderNo: string, payload: MerchantOrderActionPayload, options: RequestOptions = {}) {
    return http
      .post<unknown>(`/orders/${encodeURIComponent(orderNo)}/refund-requests`, payload, options)
      .then(normalizeActionPayload);
  },

  openDoor(orderNo: string, payload: MerchantOrderActionPayload = {}, options: RequestOptions = {}) {
    return http
      .post<unknown>(`/orders/${encodeURIComponent(orderNo)}/open-door`, payload, options)
      .then(normalizeActionPayload);
  },

  changeRoom(orderNo: string, payload: MerchantOrderActionPayload, options: RequestOptions = {}) {
    return http
      .post<unknown>(`/orders/${encodeURIComponent(orderNo)}/room-changes`, payload, options)
      .then(normalizeActionPayload);
  },
};

export default merchantOrderApi;
