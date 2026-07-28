"use strict";
const api_http = require("./http.js");
function readRecord(payload) {
  return typeof payload === "object" && payload !== null ? payload : {};
}
function readString(value) {
  if (typeof value === "string" && value.trim() !== "") {
    return value.trim();
  }
  if (typeof value === "number" && Number.isFinite(value)) {
    return String(value);
  }
  return null;
}
function readStringArray(value) {
  if (!Array.isArray(value)) {
    return [];
  }
  return value.filter((item) => typeof item === "string" && item.trim() !== "").map((item) => item.trim());
}
function normalizeContentItem(payload) {
  const record = readRecord(payload);
  return {
    ...record,
    id: Number(record.id || 0),
    content_type: readString(record.content_type) || "",
    placement_code: readString(record.placement_code) || "",
    title: readString(record.title) || "未命名内容",
    slug: readString(record.slug),
    summary: readString(record.summary),
    body: readString(record.body),
    cover_image_url: readString(record.cover_image_url),
    link_url: readString(record.link_url),
    link_label: readString(record.link_label),
    publish_at: readString(record.publish_at),
    created_at: readString(record.created_at),
    tags: readStringArray(record.tags),
    payload: readRecord(record.payload)
  };
}
function normalizeContentList(payload) {
  const record = readRecord(payload);
  const list = Array.isArray(record.items) ? record.items : [];
  const meta = readRecord(record.meta);
  return {
    items: list.map(normalizeContentItem),
    meta: {
      current_page: Number(meta.current_page || 1),
      page_size: Number(meta.page_size || list.length || 0),
      total: Number(meta.total || list.length || 0),
      total_pages: Number(meta.total_pages || (list.length > 0 ? 1 : 0))
    }
  };
}
function normalizeOverview(payload) {
  const record = readRecord(payload);
  const summary = readRecord(record.summary);
  return {
    summary: {
      total: Number(summary.total || 0),
      announcement_count: Number(summary.announcement_count || 0),
      faq_count: Number(summary.faq_count || 0),
      activity_count: Number(summary.activity_count || 0)
    }
  };
}
const contentApi = {
  overview(options = {}) {
    return api_http.http.get("/contents/overview", options).then(normalizeOverview);
  },
  list(params = {}, options = {}) {
    return api_http.http.get("/contents", {
      ...options,
      query: {
        ...params,
        ...options.query
      }
    }).then(normalizeContentList);
  },
  show(contentItemId, options = {}) {
    return api_http.http.get(`/contents/${contentItemId}`, options).then((payload) => {
      const record = readRecord(payload);
      return {
        item: normalizeContentItem(record.item)
      };
    });
  }
};
exports.contentApi = contentApi;
