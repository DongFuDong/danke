"use strict";
const api_http = require("./http.js");
function normalizeListPayload(payload) {
  if (Array.isArray(payload)) {
    return payload;
  }
  if (typeof payload !== "object" || payload === null) {
    return [];
  }
  const record = payload;
  if (Array.isArray(record.items)) {
    return record.items;
  }
  if (Array.isArray(record.list)) {
    return record.list;
  }
  if (Array.isArray(record.data)) {
    return record.data;
  }
  return [];
}
function normalizeListResponse(payload) {
  if (typeof payload !== "object" || payload === null) {
    return {
      items: [],
      meta: {}
    };
  }
  const record = payload;
  const metaRecord = typeof record.meta === "object" && record.meta !== null ? record.meta : {};
  return {
    items: normalizeListPayload(payload),
    meta: {
      current_page: typeof metaRecord.current_page === "number" ? metaRecord.current_page : typeof metaRecord.currentPage === "number" ? metaRecord.currentPage : void 0,
      page_size: typeof metaRecord.page_size === "number" ? metaRecord.page_size : typeof metaRecord.pageSize === "number" ? metaRecord.pageSize : void 0,
      total: typeof metaRecord.total === "number" ? metaRecord.total : void 0,
      total_pages: typeof metaRecord.total_pages === "number" ? metaRecord.total_pages : typeof metaRecord.totalPages === "number" ? metaRecord.totalPages : void 0,
      next_cursor: typeof metaRecord.next_cursor === "string" ? metaRecord.next_cursor : null
    }
  };
}
function readNumericField(record, ...keys) {
  for (const key of keys) {
    const value = record[key];
    if (typeof value === "number" && Number.isFinite(value)) {
      return value;
    }
  }
  return void 0;
}
function normalizeVisitorDetailResponse(payload, requestPayload = {}) {
  if (typeof payload !== "object" || payload === null) {
    return {
      info: {},
      items: [],
      meta: {}
    };
  }
  const record = payload;
  const metaRecord = typeof record.meta === "object" && record.meta !== null ? record.meta : {};
  const requestedPage = Number(requestPayload.page ?? requestPayload.current_page ?? 1) || 1;
  const requestedPageSize = Number(requestPayload.page_size ?? requestPayload.limit ?? 10) || 10;
  return {
    info: normalizeRecord(record.info),
    items: Array.isArray(record.list) ? record.list : normalizeListPayload(payload),
    meta: {
      current_page: readNumericField(metaRecord, "current_page", "currentPage") ?? requestedPage,
      page_size: readNumericField(metaRecord, "page_size", "pageSize") ?? requestedPageSize,
      total: readNumericField(metaRecord, "total"),
      total_pages: readNumericField(metaRecord, "total_pages", "totalPages"),
      next_cursor: typeof metaRecord.next_cursor === "string" ? metaRecord.next_cursor : null
    }
  };
}
function normalizeRecord(payload) {
  if (typeof payload !== "object" || payload === null) {
    return {};
  }
  return payload;
}
const collabApi = {
  listCleaningStaff(payload, options = {}) {
    return api_http.http.post("/api/alliance/getcleanIng", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((result) => normalizeListPayload(result.data ?? result));
  },
  saveCleaningStaff(payload, options = {}) {
    return api_http.http.post("/api/alliance/editcleanIng", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  },
  getCleaningStaffDetail(payload, options = {}) {
    return api_http.http.post("/api/alliance/getCleanIngDetails", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((result) => normalizeRecord(result.data ?? result));
  },
  listVisitors(payload, options = {}) {
    return api_http.http.post("/api/store/visitor", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((result) => normalizeListResponse(result.data ?? result));
  },
  getVisitorLogs(payload, options = {}) {
    return api_http.http.post("/api/store/visitorLog", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((result) => normalizeListPayload(result.data ?? result));
  },
  getVisitorDetail(payload, options = {}) {
    return api_http.http.post("/api/store/visitorLog", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((result) => normalizeVisitorDetailResponse(result.data ?? result, payload));
  },
  saveVisitor(payload, options = {}) {
    return api_http.http.post("/api/store/visitorEdit", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  },
  updateVisitorAdmin(payload, options = {}) {
    return api_http.http.post("/api/store/visitorAdminSet", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  },
  updateVisitorRemark(payload, options = {}) {
    return api_http.http.post("/api/store/visitorEdit", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  },
  getCleaningDetail(payload, options = {}) {
    return api_http.http.post("/api/alliance/getCleanIngDetails", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((result) => normalizeRecord(result.data ?? result));
  },
  getReminderStoreList(options = {}) {
    return api_http.http.post("/api/index/carport", { store_id: options.storeId }, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    }).then((result) => normalizeListPayload(result.data ?? result));
  },
  updateReminderSetting(payload, options = {}) {
    return api_http.http.post("/api/company/carportChange", payload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  }
};
exports.collabApi = collabApi;
