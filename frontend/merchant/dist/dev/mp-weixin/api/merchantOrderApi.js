"use strict";
const api_compat_orderCompat = require("./compat/orderCompat.js");
const api_http = require("./http.js");
function normalizeMeta(payload) {
  const metaSource = (typeof payload.meta === "object" && payload.meta !== null ? payload.meta : null) || (typeof payload.pagination === "object" && payload.pagination !== null ? payload.pagination : null);
  if (!metaSource) {
    return {};
  }
  return { ...metaSource };
}
function normalizeOrder(resource) {
  return api_compat_orderCompat.attachLegacyMerchantOrderCompat(resource);
}
function normalizeDetailPayload(payload) {
  if (typeof payload !== "object" || payload === null) {
    return {
      order_no: "",
      status: "",
      basic_info: {},
      amount_info: {},
      status_timeline: [],
      renewal_records: [],
      refund_records: [],
      event_records: [],
      device_actions: [],
      share_visitors: []
    };
  }
  const record = payload;
  const detailSource = (typeof record.detail === "object" && record.detail !== null ? record.detail : null) || (typeof record.detail_model === "object" && record.detail_model !== null ? record.detail_model : null);
  return detailSource || record;
}
function normalizeRecordList(payload) {
  if (Array.isArray(payload)) {
    return payload;
  }
  if (typeof payload !== "object" || payload === null) {
    return [];
  }
  const record = payload;
  const itemsSource = Array.isArray(record.items) ? record.items : Array.isArray(record.list) ? record.list : Array.isArray(record.data) ? record.data : [];
  return itemsSource;
}
function normalizeListPayload(payload) {
  if (Array.isArray(payload)) {
    return {
      items: payload.map((item) => normalizeOrder(item)),
      meta: {}
    };
  }
  if (typeof payload !== "object" || payload === null) {
    return {
      items: [],
      meta: {}
    };
  }
  const record = payload;
  const itemsSource = Array.isArray(record.items) ? record.items : Array.isArray(record.list) ? record.list : Array.isArray(record.data) ? record.data : [];
  return {
    items: itemsSource.map((item) => normalizeOrder(item)),
    meta: normalizeMeta(record)
  };
}
function normalizeActionPayload(payload) {
  if (typeof payload !== "object" || payload === null) {
    return {};
  }
  const record = payload;
  const normalized = {
    ...record
  };
  if (typeof record.order === "object" && record.order !== null) {
    normalized.order = normalizeOrder(record.order);
  }
  return normalized;
}
const merchantOrderApi = {
  list(params = {}, options = {}) {
    return api_http.http.get("/orders", {
      ...options,
      query: {
        ...params,
        ...options.query
      }
    }).then(normalizeListPayload);
  },
  detail(orderNo, options = {}) {
    return api_http.http.get(`/orders/${encodeURIComponent(orderNo)}`, {
      ...options,
      query: {
        ...options.query,
        ...options.legacyCompat ? { compat: "legacy_order_v1" } : {}
      }
    }).then(normalizeDetailPayload);
  },
  listRenewalRecords(orderNo, options = {}) {
    return api_http.http.get(`/orders/${encodeURIComponent(orderNo)}/renewals`, options).then((payload) => normalizeRecordList(payload));
  },
  listRefundRecords(orderNo, options = {}) {
    return api_http.http.get(`/orders/${encodeURIComponent(orderNo)}/refund-records`, options).then((payload) => normalizeRecordList(payload));
  },
  listEventRecords(orderNo, options = {}) {
    return api_http.http.get(`/orders/${encodeURIComponent(orderNo)}/event-records`, options).then((payload) => normalizeRecordList(payload));
  },
  listShareRecords(orderNo, options = {}) {
    return api_http.http.get(`/orders/${encodeURIComponent(orderNo)}/share-records`, options).then((payload) => normalizeRecordList(payload));
  },
  manualStart(payload, options = {}) {
    return api_http.http.post("/orders/manual-start", payload, options).then(normalizeActionPayload);
  },
  pay(payload, options = {}) {
    return api_http.http.post("/payments", payload, options);
  },
  renew(orderNo, payload, options = {}) {
    return api_http.http.post(`/orders/${encodeURIComponent(orderNo)}/renewals`, payload, options).then(normalizeActionPayload);
  },
  finish(orderNo, payload = {}, options = {}) {
    return api_http.http.post(`/orders/${encodeURIComponent(orderNo)}/finish`, payload, options).then(normalizeActionPayload);
  },
  refund(orderNo, payload, options = {}) {
    return api_http.http.post(`/orders/${encodeURIComponent(orderNo)}/refund-requests`, payload, options).then(normalizeActionPayload);
  },
  openDoor(orderNo, payload = {}, options = {}) {
    return api_http.http.post(`/orders/${encodeURIComponent(orderNo)}/open-door`, payload, options).then(normalizeActionPayload);
  },
  changeRoom(orderNo, payload, options = {}) {
    return api_http.http.post(`/orders/${encodeURIComponent(orderNo)}/room-changes`, payload, options).then(normalizeActionPayload);
  }
};
exports.merchantOrderApi = merchantOrderApi;
