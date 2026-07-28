import { attachLegacyOrderCompat, type CompatibleOrder } from './compat/orderCompat';
import { http, type RequestOptions } from './http';
import type {
  OrderDetailResource,
  OrderEventRecord,
  OrderListResponse,
  OrderRefundRecord,
  OrderRenewalRecord,
  OrderShareRecord,
  OrderSummaryResource,
  PaginationMeta,
} from './types/order';

export interface UserOrderListParams {
  page?: number;
  page_size?: number;
  status?: string;
  store_id?: string | number;
  keyword?: string;
  date_from?: string;
  date_to?: string;
}

export interface UserOrderResource extends OrderSummaryResource {}

export interface UserOrderListResponse {
  items: Array<CompatibleOrder<UserOrderResource>>;
  meta: PaginationMeta;
}

export interface UserOrderActionPayload extends Record<string, unknown> {}

export interface ScanStartOrderPayload extends UserOrderActionPayload {
  store_id: string | number;
  room_id: string | number;
  entry_code?: string;
  member_id?: string | number;
}

export interface UserPaymentIntentPayload extends Record<string, unknown> {
  scene: string;
  resource_type: 'order' | 'order_renewal' | string;
  resource_no: string;
  channel?: string;
  payer_id?: string | number;
  coupon_ids?: Array<string | number>;
  wallet_amount?: string;
  allowed_channels?: string[];
}

export interface UserOrderActionResponse extends Record<string, unknown> {
  order?: CompatibleOrder<UserOrderResource>;
  payment_intent?: Record<string, unknown> | null;
}

export interface UserOrderDetailOptions extends RequestOptions {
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

function normalizeOrder(resource: UserOrderResource): CompatibleOrder<UserOrderResource> {
  return attachLegacyOrderCompat(resource);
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

function normalizeListPayload(payload: unknown): UserOrderListResponse {
  if (Array.isArray(payload)) {
    return {
      items: payload.map((item) => normalizeOrder(item as UserOrderResource)),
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
    items: itemsSource.map((item) => normalizeOrder(item as UserOrderResource)),
    meta: normalizeMeta(record),
  };
}

function normalizeActionPayload(payload: unknown): UserOrderActionResponse {
  if (typeof payload !== 'object' || payload === null) {
    return {};
  }

  const record = payload as Record<string, unknown>;
  const normalized: UserOrderActionResponse = {
    ...record,
  };

  if (typeof record.order === 'object' && record.order !== null) {
    normalized.order = normalizeOrder(record.order as UserOrderResource);
  }

  return normalized;
}

export const orderApi = {
  list(params: UserOrderListParams = {}, options: RequestOptions = {}) {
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

  detail(orderNo: string, options: UserOrderDetailOptions = {}) {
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

  scanStart(payload: ScanStartOrderPayload, options: RequestOptions = {}) {
    return http.post<unknown>('/orders/scan-start', payload, options).then(normalizeActionPayload);
  },

  pay(payload: UserPaymentIntentPayload, options: RequestOptions = {}) {
    return http.post<Record<string, unknown>>('/payments', payload, options);
  },

  renew(orderNo: string, payload: UserOrderActionPayload, options: RequestOptions = {}) {
    return http
      .post<unknown>(`/orders/${encodeURIComponent(orderNo)}/renewals`, payload, options)
      .then(normalizeActionPayload);
  },

  finish(orderNo: string, payload: UserOrderActionPayload = {}, options: RequestOptions = {}) {
    return http
      .post<unknown>(`/orders/${encodeURIComponent(orderNo)}/finish`, payload, options)
      .then(normalizeActionPayload);
  },

  refund(orderNo: string, payload: UserOrderActionPayload, options: RequestOptions = {}) {
    return http
      .post<unknown>(`/orders/${encodeURIComponent(orderNo)}/refund-requests`, payload, options)
      .then(normalizeActionPayload);
  },

  openDoor(orderNo: string, payload: UserOrderActionPayload = {}, options: RequestOptions = {}) {
    return http
      .post<unknown>(`/orders/${encodeURIComponent(orderNo)}/open-door`, payload, options)
      .then(normalizeActionPayload);
  },
};

export default orderApi;
